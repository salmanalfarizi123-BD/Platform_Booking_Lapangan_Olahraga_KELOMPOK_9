<?php

namespace App\Policies;

use App\Models\Booking;
use App\Models\User;

class BookingPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAdmin() || $user->isOwner();
    }

    public function create(User $user): bool
    {
        return false; // booking dibuat lewat BookingService
    }

    public function update(User $user, Booking $booking): bool
    {
        return false;
    }

    public function delete(User $user, Booking $booking): bool
    {
        return false;
    }

    public function deleteAny(User $user): bool
    {
        return false;
    }

    public function view(User $user, Booking $booking): bool
    {
        return $user->isAdmin()
            || $booking->user_id === $user->id
            || $booking->venue->owner_id === $user->id;
    }

    /** Hanya pemilik booking yang boleh membayar / menjadwal ulang / mengulas. */
    public function own(User $user, Booking $booking): bool
    {
        return $booking->user_id === $user->id;
    }

    public function cancel(User $user, Booking $booking): bool
    {
        return $this->view($user, $booking);
    }

    /** Owner venue / admin: check-in, batalkan sebagai pengelola. */
    public function manage(User $user, Booking $booking): bool
    {
        return $user->isAdmin() || $booking->venue->owner_id === $user->id;
    }
}
