<?php

namespace App\Policies;

use App\Models\Resident;
use App\Models\User;

class ResidentPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Resident $resident): bool
    {
        return $user->isAdmin() || $user->id === $resident->user_id;
    }

    public function create(User $user): bool
    {
        return $user->isAdmin();
    }

    public function update(User $user, Resident $resident): bool
    {
        return $user->isAdmin();
    }
}
