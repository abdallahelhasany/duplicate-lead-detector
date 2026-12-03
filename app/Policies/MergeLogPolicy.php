<?php

namespace App\Policies;

use App\Models\User;

class MergeLogPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }
}
