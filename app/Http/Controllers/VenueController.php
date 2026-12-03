<?php

namespace App\Http\Controllers;

use App\Enums\Sport;
use App\Models\Court;
use App\Models\Facility;
use App\Models\Venue;
use App\Services\AvailabilityService;
use Carbon\Carbon;
use Illuminate\Http\Request;

class VenueController extends Controller
{
    public function index(Request $request, AvailabilityService $availability)
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'sport' => ['nullable', 'in:futsal,badminton'],
            'city' => ['nullable', 'string', 'max:80'],
            'min_price' => ['nullable', 'integer', 'min:0'],
            'max_price' => ['nullable', 'integer', 'min:0'],
            'rating' => ['nullable', 'integer', 'between:1,5'],
            'facilities' => ['nullable', 'array'],
            'facilities.*' => ['integer'],
            'sort' => ['nullable', 'in:latest,cheapest,rating,popular'],
        ]);

        $query = Venue::approved()
            ->with(['courts', 'facilities'])
            ->withAvg('reviews', 'rating')
            ->withCount(['reviews', 'bookings'])
            ->withMin('courts', 'price_regular');

        if (! empty($filters['q'])) {
            $term = '%'.$filters['q'].'%';
            $query->where(fn ($q) => $q->where('name', 'like', $term)->orWhere('address', 'like', $term)->orWhere('city', 'like', $term));
        }
        if (! empty($filters['city'])) {
            $query->where('city', $filters['city']);
        }
        if (! empty($filters['sport'])) {
            $query->where(fn ($w) => $w
                ->whereHas('courts', fn ($q) => $q->where('sport', $filters['sport'])->where('is_active', true))
                ->orWhere('sports_hint', 'like', '%'.$filters['sport'].'%'));
        }
        if (isset($filters['min_price']) || isset($filters['max_price'])) {
            $query->whereHas('courts', function ($q) use ($filters) {
                if (isset($filters['min_price'])) {
                    $q->where('price_regular', '>=', $filters['min_price']);
                }
                if (isset($filters['max_price'])) {
                    $q->where('price_regular', '<=', $filters['max_price']);
                }
            });
        }
        foreach ($filters['facilities'] ?? [] as $facilityId) {
            $query->whereHas('facilities', fn ($q) => $q->where('facilities.id', $facilityId));
        }
        if (! empty($filters['rating'])) {
            $query->whereRaw('(select avg(rating) from reviews where reviews.venue_id = venues.id) >= ?', [$filters['rating']]);
        }

        match ($filters['sort'] ?? 'popular') {
            'cheapest' => $query->orderBy('courts_min_price_regular'),
            'rating' => $query->orderByDesc('reviews_avg_rating'),
            'latest' => $query->latest(),
            default => $query->orderByDesc('bookings_count'),
        };

        $venues = $query->paginate(9)->withQueryString();
        $availability->attachStrips($venues->getCollection());

        return view('venues.index', [
            'venues' => $venues,
            'cities' => Venue::approved()->distinct()->orderBy('city')->pluck('city'),
            'facilities' => Facility::orderBy('name')->get(),
            'filters' => $filters,
        ]);
    }

    public function show(Request $request, Venue $venue)
    {
        $user = $request->user();
        $canPreview = $user && ($user->isAdmin() || $venue->owner_id === $user->id);
        abort_unless($venue->status->value === 'approved' || $canPreview, 404);

        $venue->load(['courts' => fn ($q) => $q->where('is_active', true)->orderBy('sport')->orderBy('name'), 'photos', 'facilities', 'owner'])
            ->loadAvg('reviews', 'rating')
            ->loadCount('reviews');

        $reviews = $venue->reviews()->with('user')->latest()->limit(10)->get();

        $maxDate = today()->addDays(config('booking.max_advance_days'))->format('Y-m-d');
        $pref = ['court' => null, 'date' => today()->format('Y-m-d'), 'start' => null];
        $reqDate = (string) $request->query('date');
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $reqDate) && $reqDate >= $pref['date'] && $reqDate <= $maxDate) {
            $pref['date'] = $reqDate;
        }
        if ($venue->courts->contains('id', (int) $request->query('court'))) {
            $pref['court'] = (int) $request->query('court');
        }
        if (preg_match('/^([01]\d|2[0-3]):00$/', (string) $request->query('start'))) {
            $pref['start'] = (string) $request->query('start');
        }

        return view('venues.show', [
            'pref' => $pref,
            'venue' => $venue,
            'reviews' => $reviews,
            'isFavorite' => $user ? $user->favoriteVenues()->where('venues.id', $venue->id)->exists() : false,
            'courtsJson' => $venue->courts->map(fn ($c) => [
                'id' => $c->id,
                'name' => $c->name,
                'sport' => $c->sport->label(),
                'surface' => $c->surface,
            ])->values(),
        ]);
    }

    /** JSON slot per jam untuk widget pemilih jadwal. */
    public function slots(Request $request, Court $court, AvailabilityService $availability)
    {
        $data = $request->validate([
            'date' => ['required', 'date_format:Y-m-d'],
            'exclude' => ['nullable', 'integer'],
        ]);

        $court->load('venue');
        $date = Carbon::createFromFormat('Y-m-d', $data['date'])->startOfDay();

        return response()->json([
            'court' => $court->name,
            'slots' => $availability->slots($court, $date, $data['exclude'] ?? null)->map(fn ($s) => [
                'time' => $s['time'],
                'label' => $s['label'],
                'price' => $s['price'],
                'status' => $s['status'],
            ])->values(),
        ]);
    }
}
