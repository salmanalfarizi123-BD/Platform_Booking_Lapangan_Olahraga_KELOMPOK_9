<?php

namespace App\Http\Controllers;

use App\Models\Venue;
use App\Services\AvailabilityService;
use Illuminate\Http\Request;

class FavoriteController extends Controller
{
    public function index(Request $request, AvailabilityService $availability)
    {
        $venues = $request->user()->favoriteVenues()
            ->approved()
            ->with(['courts', 'facilities'])
            ->withAvg('reviews', 'rating')
            ->withCount('reviews')
            ->withMin('courts', 'price_regular')
            ->paginate(9);

        $availability->attachStrips($venues->getCollection());

        return view('venues.favorites', ['venues' => $venues]);
    }

    public function toggle(Request $request, Venue $venue)
    {
        $request->user()->favoriteVenues()->toggle($venue->id);

        return back();
    }
}
