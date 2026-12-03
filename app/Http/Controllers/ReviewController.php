<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\Review;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class ReviewController extends Controller
{
    public function store(Request $request, Booking $booking)
    {
        Gate::authorize('own', $booking);

        if (! $booking->canBeReviewed()) {
            return back()->withErrors(['review' => 'Ulasan hanya bisa diberikan sekali, setelah Anda bermain.']);
        }

        $data = $request->validate([
            'rating' => ['required', 'integer', 'between:1,5'],
            'comment' => ['nullable', 'string', 'max:1000'],
        ]);

        Review::create([
            ...$data,
            'booking_id' => $booking->id,
            'user_id' => $request->user()->id,
            'venue_id' => $booking->venue_id,
        ]);

        return back()->with('success', 'Terima kasih atas ulasan Anda!');
    }
}
