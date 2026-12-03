<?php

namespace App\Http\Controllers;

use App\Enums\Sport;
use App\Models\Court;
use App\Models\Venue;
use App\Services\AvailabilityService;

class HomeController extends Controller
{
    public function index(AvailabilityService $availability)
    {
        $featured = Venue::approved()
            ->whereNull('source')
            ->with(['courts', 'facilities'])
            ->withAvg('reviews', 'rating')
            ->withCount(['reviews', 'bookings'])
            ->withMin('courts', 'price_regular')
            ->orderByDesc('bookings_count')
            ->limit(6)
            ->get();

        $availability->attachStrips($featured);

        $cities = Venue::approved()->distinct()->orderBy('city')->pluck('city');

        $sportCounts = [];
        foreach (Sport::cases() as $sport) {
            $sportCounts[$sport->value] = Venue::approved()
                ->where(fn ($w) => $w
                    ->whereHas('courts', fn ($q) => $q->where('sport', $sport->value)->where('is_active', true))
                    ->orWhere('sports_hint', 'like', '%'.$sport->value.'%'))->count();
        }

        return view('home', [
            'featured' => $featured,
            'cities' => $cities,
            'sportCounts' => $sportCounts,
            'stats' => ['venues' => Venue::approved()->count(), 'courts' => Court::count(), 'cities' => $cities->count()],
            'sports' => Sport::cases(),
        ]);
    }
}
