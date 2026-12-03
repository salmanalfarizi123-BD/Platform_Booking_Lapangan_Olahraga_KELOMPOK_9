<?php

namespace Database\Seeders;

use App\Enums\BookingStatus;
use App\Enums\VenueStatus;
use App\Models\Booking;
use App\Models\BookingItem;
use App\Models\Court;
use App\Models\Facility;
use App\Models\Review;
use App\Models\User;
use App\Models\Venue;
use App\Models\Voucher;
use App\Services\BookingService;
use App\Services\PricingService;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    private function makeUser(array $data): User
    {
        $user = new User($data);
        $user->email_verified_at = now();
        $user->save();

        return $user;
    }

    public function run(): void
    {
        mt_srand(2026);

        // ---------------------------------------------------------- Pengguna
        $this->makeUser(['name' => 'Admin PlayField', 'email' => 'admin@playfield.test', 'phone' => '081200000001', 'password' => 'password123', 'role' => 'admin']);
        $owners = [
            $this->makeUser(['name' => 'Budi Santoso', 'email' => 'owner@playfield.test', 'phone' => '081200000002', 'password' => 'password123', 'role' => 'owner']),
            $this->makeUser(['name' => 'Siti Rahmawati', 'email' => 'owner2@playfield.test', 'phone' => '081200000003', 'password' => 'password123', 'role' => 'owner']),
            $this->makeUser(['name' => 'Hendra Wijaya', 'email' => 'owner3@playfield.test', 'phone' => '081200000004', 'password' => 'password123', 'role' => 'owner']),
        ];
        $customers = collect([
            ['Rizky Pratama', 'pemain@playfield.test'], ['Dewi Lestari', 'dewi@playfield.test'], ['Agus Setiawan', 'agus@playfield.test'],
            ['Nadia Putri', 'nadia@playfield.test'], ['Fajar Nugroho', 'fajar@playfield.test'], ['Maya Anggraini', 'maya@playfield.test'],
        ])->map(fn ($c, $i) => $this->makeUser(['name' => $c[0], 'email' => $c[1], 'phone' => '0813000000'.str_pad($i, 2, '0', STR_PAD_LEFT), 'password' => 'password123', 'role' => 'customer']));

        // ---------------------------------------------------------- Fasilitas
        $facilities = collect(['Parkir luas', 'Toilet bersih', 'Mushola', 'Kantin', 'Ruang ganti', 'WiFi', 'Loker', 'Sewa sepatu', 'Tribun penonton', 'Ber-AC'])
            ->map(fn ($n) => Facility::create(['name' => $n]));

        // ---------------------------------------------------------- Venue
       $venueData = [
            ['Arena Juara Futsal', 0, 'Surabaya', 'Jl. Raya Darmo Permai No. 21', -7.2845, 112.7117, 'venues/Y15D1rOIge0vBKayAxLhuquWz3Q9j5QCCfaWqwzC.jpg', [['Lapangan A', 'futsal', 'Vinyl', 120000, 150000, 180000], ['Lapangan B', 'futsal', 'Sintetis', 100000, 130000, 160000]]],
            ['Smash Point Badminton', 0, 'Surabaya', 'Jl. Manyar Kertoarjo No. 8', -7.2840, 112.7621, 'venues/21vqMgtJ3Ec1npcr27Dq1gI5Kl9dt8WHFMXWrOGY.png', [['Court 1', 'badminton', 'Karpet Vinyl', 55000, 70000, 85000], ['Court 2', 'badminton', 'Karpet Vinyl', 55000, 70000, 85000], ['Court 3', 'badminton', 'Parquet', 65000, 80000, 95000]]],
            ['Rungkut Sport Center', 1, 'Surabaya', 'Jl. Rungkut Industri No. 45', -7.3341, 112.7686, 'venues/3rIFNuLiB8BAX2tZcaUiywj4jtTXGpPZb6B9siks.png', [['Futsal 1', 'futsal', 'Interlock', 90000, 120000, 150000], ['Badminton 1', 'badminton', 'Karpet Vinyl', 50000, 65000, 75000]]],
            ['Bintang Futsal Gubeng', 1, 'Surabaya', 'Jl. Raya Gubeng No. 112', -7.2756, 112.7506, 'venues/3zmQXX9T8yG5C8lSwzNRDS5baKqcLhg7sCltxFXL.jpg', [['Lapangan Utama', 'futsal', 'Vinyl', 110000, 140000, 170000], ['Lapangan Mini', 'futsal', 'Sintetis', 80000, 100000, 120000]]],
            ['GOR Kenjeran Prima', 2, 'Surabaya', 'Jl. Kenjeran No. 3', -7.2504, 112.7872, 'venues/43Kn49WdDtrgK9SDgdqB1VLbpEp7D4LqxLWUgWCE.png', [['Court A', 'badminton', 'Parquet', 80000, 100000, 120000], ['Court B', 'badminton', 'Parquet', 80000, 100000, 120000], ['Futsal Indoor', 'futsal', 'Vinyl', 200000, 250000, 300000]]],
            ['Wonokromo Court', 2, 'Surabaya', 'Jl. Wonokromo No. 77', -7.3052, 112.7370, 'venues/4b6X3FxR7xaV1gbUZRMlthy8F0pTrM27aLxUbWke.jpg', [['Lapangan 1', 'futsal', 'Sintetis', 130000, 160000, 190000], ['Court Bulutangkis', 'badminton', 'Karpet Vinyl', 60000, 75000, 90000]]],
        ];

        $courts = collect();
        foreach ($venueData as $i => [$name, $ownerIdx, $city, $address, $lat, $lng, $cover, $courtRows]) {
            $venue = Venue::create([
                'owner_id' => $owners[$ownerIdx]->id, 'name' => $name, 'city' => $city, 'address' => $address,
                'latitude' => $lat, 'longitude' => $lng, 'phone' => '0318'.mt_rand(100000, 999999),
                'cover_image' => $cover,
                'description' => "{$name} menyediakan lapangan berstandar dengan pencahayaan terang, ventilasi baik, dan area parkir luas. Cocok untuk latihan rutin, mabar, maupun turnamen kecil.\n\nPetugas siap membantu persewaan bola, raket, dan shuttlecock.",
                'open_time' => '08:00', 'close_time' => $i % 2 === 0 ? '23:00' : '22:00',
                'status' => VenueStatus::Approved,
            ]);
            $venue->facilities()->sync($facilities->random(mt_rand(4, 7))->pluck('id'));

            foreach ($courtRows as [$cName, $sport, $surface, $reg, $weekend, $prime]) {
                $courts->push(Court::create([
                    'venue_id' => $venue->id, 'name' => $cName, 'sport' => $sport, 'surface' => $surface,
                    'price_regular' => $reg, 'price_weekend' => $weekend, 'price_prime' => $prime - 20000 < $reg ? $reg + 20000 : $prime,
                    'prime_start' => '18:00', 'prime_end' => '22:00', 'is_active' => true,
                ]));
            }
        }

        // Venue yang menunggu verifikasi (untuk demo alur admin)
        $pending = Venue::create([
            'owner_id' => $owners[2]->id, 'name' => 'Garuda Futsal Baru', 'city' => 'Bandung', 'address' => 'Jl. Soekarno Hatta No. 9',
            'open_time' => '09:00', 'close_time' => '22:00', 'status' => VenueStatus::Pending,
        ]);
        Court::create(['venue_id' => $pending->id, 'name' => 'Lapangan 1', 'sport' => 'futsal', 'surface' => 'Vinyl', 'price_regular' => 110000, 'is_active' => true]);

        // ---------------------------------------------------------- Voucher
        Voucher::create(['code' => 'WELCOME10', 'description' => 'Diskon 10% pemain baru', 'type' => 'percent', 'value' => 10, 'max_discount' => 25000, 'min_amount' => 50000]);
        Voucher::create(['code' => 'HEMAT20K', 'description' => 'Potongan Rp 20.000 untuk transaksi min. Rp 100.000', 'type' => 'fixed', 'value' => 20000, 'min_amount' => 100000, 'quota' => 100, 'ends_at' => now()->addMonths(3)]);

        // ---------------------------------------------------------- Riwayat booking (selesai + ulasan)
        $pricing = app(PricingService::class);
        $used = [];
        $comments = ['Lapangan bersih dan lantainya nyaman.', 'Pencahayaan bagus, pelayanan ramah.', 'Booking mudah, tempat sesuai foto.', 'Parkir luas, toilet bersih.', 'Harga sebanding dengan kualitas.', 'Akan main lagi di sini.'];

        for ($n = 0; $n < 45; $n++) {
            $court = $courts->random();
            $hours = mt_rand(1, 2);
            $start = now()->subDays(mt_rand(1, 40))->setTime(mt_rand(16, 20), 0, 0);
            $keys = collect(range(0, $hours - 1))->map(fn ($h) => $court->id.'|'.$start->copy()->addHours($h)->format('Y-m-d H:i'));
            if ($keys->contains(fn ($k) => isset($used[$k]))) {
                continue;
            }
            $keys->each(function ($k) use (&$used) { $used[$k] = true; });

            $customer = $customers->random();
            $prices = collect(range(0, $hours - 1))->map(fn ($h) => $pricing->slotPrice($court, $start->copy()->addHours($h)));
            $total = $prices->sum();

            $booking = Booking::create([
                'code' => 'PLF'.$start->format('ymd').strtoupper(Str::random(4)), 'user_id' => $customer->id,
                'venue_id' => $court->venue_id, 'court_id' => $court->id, 'customer_name' => $customer->name, 'customer_phone' => $customer->phone,
                'play_date' => $start->format('Y-m-d'), 'starts_at' => $start, 'ends_at' => $start->copy()->addHours($hours), 'hours' => $hours,
                'subtotal' => $total, 'discount' => 0, 'total' => $total, 'platform_fee' => intdiv($total * config('booking.commission_percent'), 100),
                'payment_option' => 'full', 'payment_method' => collect(['qris', 'bank_transfer', 'gopay'])->random(),
                'amount_due_now' => $total, 'paid_amount' => $total, 'status' => BookingStatus::Completed, 'paid_at' => $start->copy()->subDay(),
            ]);

            foreach ($prices as $h => $price) {
                BookingItem::create([
                    'booking_id' => $booking->id, 'court_id' => $court->id,
                    'slot_start' => $start->copy()->addHours($h), 'slot_end' => $start->copy()->addHours($h + 1),
                    'price' => $price, 'active_slot' => $court->id.'|'.$start->copy()->addHours($h)->format('Y-m-d H:i'),
                ]);
            }

            if (mt_rand(1, 100) <= 65) {
                Review::create([
                    'booking_id' => $booking->id, 'user_id' => $customer->id, 'venue_id' => $court->venue_id,
                    'rating' => collect([3, 4, 4, 5, 5, 5])->random(), 'comment' => $comments[array_rand($comments)],
                ]);
            }
        }

        // ---------------------------------------------------------- Booking mendatang (lewat BookingService)
        $service = app(BookingService::class);
        foreach ([[0, 1, ['19:00', '20:00']], [1, 2, ['18:00']], [3, 1, ['20:00', '21:00']]] as [$courtIdx, $days, $hrs]) {
            $court = $courts[$courtIdx]->load('venue');
            $booking = $service->create($court, today()->addDays($days), $hrs, $customers[0]);
            $booking->update(['status' => BookingStatus::Paid, 'paid_amount' => $booking->total, 'paid_at' => now(), 'expires_at' => null, 'payment_method' => 'qris']);
        }
    }
}
