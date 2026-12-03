<?php

namespace App\Policies;

use App\Models\Lead;
use App\Models\User;

class LeadPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Lead $lead): bool
    {
        return true;
    }

    /** Importing and scanning leads is limited to reviewers and admins. */
    public function create(User $user): bool
    {
        return $user->canReview();
    }
}
