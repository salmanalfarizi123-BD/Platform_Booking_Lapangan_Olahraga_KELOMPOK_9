<?php

namespace App\Console\Commands;

use App\Enums\Role;
use App\Enums\VenueStatus;
use App\Models\Venue;
use App\Models\VenuePhoto;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Impor direktori lapangan futsal & badminton se-Indonesia dari OpenStreetMap (data nyata,
 * bukan buatan), lalu ambil foto asli bila tersedia.
 *
 *   php artisan venues:import                    # seluruh Indonesia
 *   php artisan venues:import --city=Surabaya    # satu kota saja (lebih cepat untuk uji coba)
 *   php artisan venues:import --geocode          # isi kota yang kosong lewat Nominatim (1 req/detik)
 *   php artisan venues:import --photos           # ambil foto (tag OSM image/Wikimedia, lalu Google Places)
 */
class ImportVenues extends Command
{
    protected $signature = 'venues:import {--city= : Batasi ke satu kota} {--geocode : Cari nama kota via Nominatim} {--photos : Unduh foto asli} {--limit=0 : Batasi jumlah (uji coba)} {--refresh : Unduh ulang data OSM (abaikan cache)} {--photos-only : Hanya cari foto untuk venue hasil impor yang belum punya foto}';

    protected $description = 'Impor lapangan futsal & badminton dari OpenStreetMap beserta foto aslinya';

    private const MIRRORS = [
        'https://overpass-api.de/api/interpreter',
        'https://overpass.kumi.systems/api/interpreter',
        'https://maps.mail.ru/osm/tools/overpass/api/interpreter',
    ];
    private const UA = 'PlayField/1.0 (venue directory import)';

    public function handle(): int
    {
        if ($this->option('photos-only')) {
            return $this->photosOnly();
        }

        $owner = User::firstOrCreate(
            ['email' => 'direktori@playfield.test'],
            ['name' => 'Direktori PlayField', 'phone' => '0', 'password' => Str::random(40), 'role' => Role::Owner->value],
        );

        $this->info('Mengambil data dari OpenStreetMap (bisa beberapa menit)...');
        $elements = $this->fetchOverpass();
        $this->info(count($elements).' objek ditemukan.');

        $limit = (int) $this->option('limit');
        $created = $skipped = 0;
        $bar = $this->output->createProgressBar(count($elements));

        foreach ($elements as $el) {
            $bar->advance();
            $tags = $el['tags'] ?? [];
            $lat = $el['lat'] ?? $el['center']['lat'] ?? null;
            $lng = $el['lon'] ?? $el['center']['lon'] ?? null;
            $name = trim($tags['name'] ?? '');
            if (! $lat || ! $lng || $name === '') { $skipped++; continue; } // tanpa nama tidak berguna untuk direktori

            $sports = collect(explode(';', $tags['sport'] ?? ''))->map(fn ($s) => trim($s))
                ->filter(fn ($s) => in_array($s, ['futsal', 'badminton']))->unique()->values();
            if ($sports->isEmpty()) { $skipped++; continue; }

            $city = $tags['addr:city'] ?? $tags['addr:county'] ?? $tags['addr:subdistrict'] ?? null;
            if (! $city && $this->option('geocode')) {
                $city = $this->reverseCity($lat, $lng);
            }
            if (! $city) { $skipped++; continue; }
            $city = Str::of($city)->replaceMatches('/^(Kota|Kabupaten|Kab\.)\s+/i', '')->title()->toString();
            $onlyCity = $this->option('city') ?: config('booking.city');
            if ($onlyCity && strcasecmp($city, $onlyCity) !== 0) { $skipped++; continue; }

            $extId = $el['type'][0].$el['id'];
            if (Venue::withTrashed()->where('source', 'osm')->where('external_id', $extId)->exists()) { $skipped++; continue; }

            $address = collect([
                trim(($tags['addr:street'] ?? '').' '.($tags['addr:housenumber'] ?? '')),
                $tags['addr:suburb'] ?? $tags['addr:subdistrict'] ?? null,
            ])->filter()->implode(', ') ?: "Sekitar {$city} (lihat peta)";

            $venue = Venue::create([
                'owner_id' => $owner->id, 'name' => Str::limit($name, 120, ''), 'city' => $city, 'address' => $address,
                'latitude' => $lat, 'longitude' => $lng,
                'phone' => $tags['phone'] ?? $tags['contact:phone'] ?? null,
                'description' => 'Lapangan '.$sports->implode(' & ')." di {$city}. Data dari OpenStreetMap; booking online tersedia setelah pemilik bergabung.",
                'status' => VenueStatus::Approved,
                'source' => 'osm', 'external_id' => $extId, 'sports_hint' => $sports->implode(','),
            ]);
            $created++;

            if ($this->option('photos')) {
                $this->attachPhoto($venue, $tags);
            }
            if ($limit && $created >= $limit) { break; }
        }

        $bar->finish();
        $this->newLine(2);
        $this->info("Selesai: {$created} venue baru, {$skipped} dilewati (tanpa nama/kota/olahraga atau sudah ada).");

        return self::SUCCESS;
    }

    private function photosOnly(): int
    {
        $tagsById = [];
        foreach ($this->fetchOverpass() as $el) {
            $tagsById[$el['type'][0].$el['id']] = $el['tags'] ?? [];
        }

        $venues = Venue::where('source', 'osm')->whereNull('cover_image')->get();
        $this->info($venues->count().' venue belum punya foto.');
        $got = 0;
        foreach ($venues as $venue) {
            $this->attachPhoto($venue, $tagsById[$venue->external_id] ?? []);
            $got += $venue->fresh()->cover_image ? 1 : 0;
        }
        $this->info("Foto berhasil didapat untuk {$got} venue.");

        return self::SUCCESS;
    }

    private function fetchOverpass(): array
    {
        $cache = storage_path('app/osm-venues.json');
        if (! $this->option('refresh') && is_file($cache)) {
            $this->info('Memakai cache lokal (pakai --refresh untuk unduh ulang).');

            return json_decode(file_get_contents($cache), true) ?: [];
        }

        $query = '[out:json][timeout:600];area["ISO3166-1"="ID"][admin_level=2]->.a;'
            .'(nwr["sport"~"futsal|badminton"]["leisure"~"pitch|sports_centre|sports_hall"](area.a););out center tags;';

        for ($round = 1; $round <= 4; $round++) {
            foreach (self::MIRRORS as $url) {
                try {
                    $res = Http::withHeaders(['User-Agent' => self::UA])->timeout(700)->asForm()->post($url, ['data' => $query]);
                    if ($res->successful() && is_array($res->json('elements'))) {
                        $elements = $res->json('elements');
                        file_put_contents($cache, json_encode($elements));

                        return $elements;
                    }
                    $this->warn("  {$url} -> HTTP {$res->status()}");
                } catch (\Throwable $e) {
                    $this->warn("  {$url} -> ".Str::limit($e->getMessage(), 80));
                }
            }
            $wait = 20 * $round;
            $this->warn("Server sibuk, coba lagi {$wait} detik lagi (percobaan {$round}/4)...");
            sleep($wait);
        }

        throw new \RuntimeException('Semua server Overpass sibuk. Coba lagi beberapa menit lagi atau di luar jam ramai.');
    }

    private function reverseCity(float $lat, float $lng): ?string
    {
        usleep(1_100_000); // kebijakan Nominatim: maks 1 request/detik
        $r = Http::withHeaders(['User-Agent' => self::UA])->get('https://nominatim.openstreetmap.org/reverse', [
            'lat' => $lat, 'lon' => $lng, 'format' => 'jsonv2', 'zoom' => 10, 'accept-language' => 'id',
        ]);
        $a = $r->json('address', []);

        return $a['city'] ?? $a['town'] ?? $a['county'] ?? $a['municipality'] ?? null;
    }

    /** Urutan: tag image OSM -> Wikimedia Commons -> Google Places (butuh GOOGLE_PLACES_KEY). */
    private function attachPhoto(Venue $venue, array $tags): void
    {
        $url = null;
        if (! empty($tags['image']) && Str::startsWith($tags['image'], 'http')) {
            $url = $tags['image'];
        } elseif (! empty($tags['wikimedia_commons']) && Str::startsWith($tags['wikimedia_commons'], 'File:')) {
            $url = 'https://commons.wikimedia.org/wiki/Special:FilePath/'.rawurlencode(substr($tags['wikimedia_commons'], 5)).'?width=1200';
        } elseif ($key = env('GOOGLE_PLACES_KEY')) {
            $url = $this->googlePhotoUrl($venue, $key);
        }
        if (! $url) { return; }

        try {
            $img = Http::withHeaders(['User-Agent' => self::UA])->timeout(30)->get($url);
            if (! $img->ok() || ! Str::startsWith($img->header('Content-Type'), 'image/')) { return; }
            $path = 'venues/'.$venue->slug.'.jpg';
            Storage::disk('public')->put($path, $img->body());
            $venue->update(['cover_image' => $path]);
            VenuePhoto::create(['venue_id' => $venue->id, 'path' => $path]);
        } catch (\Throwable $e) {
            $this->warn(" foto gagal untuk {$venue->name}: ".$e->getMessage());
        }
    }

    private function googlePhotoUrl(Venue $venue, string $key): ?string
    {
        $r = Http::withHeaders(['X-Goog-Api-Key' => $key, 'X-Goog-FieldMask' => 'places.displayName,places.photos'])
            ->post('https://places.googleapis.com/v1/places:searchText', [
                'textQuery' => $venue->name.' '.$venue->city,
                'maxResultCount' => 1,
                'locationBias' => ['circle' => ['center' => ['latitude' => (float) $venue->latitude, 'longitude' => (float) $venue->longitude], 'radius' => 300.0]],
            ]);
        $photo = $r->json('places.0.photos.0.name');

        return $photo ? "https://places.googleapis.com/v1/{$photo}/media?maxWidthPx=1200&key={$key}" : null;
    }
}
