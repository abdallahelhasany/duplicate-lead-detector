<?php

namespace App\Policies;

use App\Models\DuplicatePair;
use App\Models\User;

class DuplicatePairPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, DuplicatePair $pair): bool
    {
        return true;
    }

    public function merge(User $user, DuplicatePair $pair): bool
    {
        return $user->canReview() && ($pair->isPending() || $pair->status === DuplicatePair::CONFIRMED);
    }

    public function reject(User $user, DuplicatePair $pair): bool
    {
        return $user->canReview() && ($pair->isPending() || $pair->status === DuplicatePair::REJECTED);
    }
}
