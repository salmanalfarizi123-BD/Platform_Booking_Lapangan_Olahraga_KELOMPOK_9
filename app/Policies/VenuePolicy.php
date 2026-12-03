<?php

namespace App\Policies;

use App\Models\User;
use App\Models\Venue;

class VenuePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAdmin() || $user->isOwner();
    }

    public function view(User $user, Venue $venue): bool
    {
        return $user->isAdmin() || $venue->owner_id === $user->id;
    }

    public function create(User $user): bool
    {
        return $user->isOwner();
    }

    public function deleteAny(User $user): bool
    {
        return false;
    }

    public function update(User $user, Venue $venue): bool
    {
        return $user->isAdmin() || $venue->owner_id === $user->id;
    }

    public function delete(User $user, Venue $venue): bool
    {
        return $this->update($user, $venue);
    }
}
