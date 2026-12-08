<?php

namespace App\Policies;

use App\Models\Booking;
use App\Models\User;

class BookingPolicy
{
    public function viewAny(User $user): bool
    {
        return true; // controller membatasi cakupan data (milik sendiri vs semua untuk admin)
    }

    public function view(User $user, Booking $booking): bool
    {
        return $user->isAdmin() || $user->id === $booking->user_id;
    }

    public function create(User $user): bool
    {
        // calon penghuni & penghuni boleh mengajukan; admin via Gate::before
        return $user->isProspective() || $user->isTenant();
    }

    public function cancel(User $user, Booking $booking): bool
    {
        return $user->isAdmin()
            || ($user->id === $booking->user_id && $booking->status === Booking::STATUS_PENDING);
    }

    public function approve(User $user, Booking $booking): bool
    {
        return $user->isAdmin();
    }

    public function reject(User $user, Booking $booking): bool
    {
        return $user->isAdmin();
    }
}
