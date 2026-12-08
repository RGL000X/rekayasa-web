<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\Room;
use Illuminate\Contracts\View\View;

class ProspectiveController extends Controller
{
    /** Dashboard calon penghuni: informasi kamar + pengajuan milik sendiri + status. */
    public function dashboard(): View
    {
        $user = auth()->user();

        $bookings = Booking::query()
            ->with(['room.building'])
            ->where('user_id', $user->id)
            ->latest()
            ->get();

        return view('prospective.dashboard', [
            'bookings' => $bookings,
            'pendingCount' => $bookings->where('status', Booking::STATUS_PENDING)->count(),
            'approvedCount' => $bookings->where('status', Booking::STATUS_APPROVED)->count(),
            'availableRoomCount' => Room::where('status', Room::STATUS_AVAILABLE)->count(),
            'unreadCount' => $user->unreadNotifications()->count(),
        ]);
    }
}
