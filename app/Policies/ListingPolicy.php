<?php

namespace App\Policies;

use App\Models\Listing;
use App\Models\User;

class ListingPolicy
{
    public function update(User $user, Listing $listing): bool
    {
        return $user->hasVerifiedEmail() && $listing->owner_id === $user->id
            && ! $listing->collectionRecord()->where('status', 'withdrawn')->exists();
    }

    public function archive(User $user, Listing $listing): bool
    {
        return $this->update($user, $listing);
    }
}
