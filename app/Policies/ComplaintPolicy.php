<?php

namespace App\Policies;

use App\Models\Complaint;
use App\Models\User;

class ComplaintPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Complaint $complaint): bool
    {
        return $user->isAdmin() || $user->id === $complaint->user_id;
    }

    public function create(User $user): bool
    {
        return $user->isTenant(); // penghuni mengajukan keluhan; admin via Gate::before
    }

    public function update(User $user, Complaint $complaint): bool
    {
        return $user->isAdmin(); // status/ penanganan hanya admin
    }
}
