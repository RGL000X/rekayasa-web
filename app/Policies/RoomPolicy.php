<?php

namespace App\Policies;

use App\Models\Room;
use App\Models\User;

class RoomPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAdmin();
    }

    public function view(User $user, Room $room): bool
    {
        return $user->isAdmin();
    }

    public function create(User $user): bool
    {
        return $user->isAdmin();
    }

    public function update(User $user, Room $room): bool
    {
        return $user->isAdmin();
    }

    /**
     * Kamar berpenghuni/terbooking tidak boleh dihapus; tidak ada penghapusan data riwayat.
     */
    public function delete(User $user, Room $room): bool
    {
        return $user->isAdmin() && ! $room->isInUse();
    }
}
