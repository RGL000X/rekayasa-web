<?php

namespace App\Http\Controllers;

use App\Models\Building;
use App\Models\Room;
use Illuminate\Contracts\View\View;

class PublicController extends Controller
{
    /** Beranda / katalog publik (D.1). */
    public function home(): View
    {
        $buildings = Building::query()->withCount('rooms')->orderBy('name')->get();

        $rooms = Room::query()
            ->with('building')
            ->orderByRaw("CASE WHEN status = 'available' THEN 0 ELSE 1 END")
            ->orderBy('number')
            ->get();

        return view('public.home', [
            'buildings' => $buildings,
            'rooms' => $rooms,
            'buildingCount' => $buildings->count(),
            'roomCount' => $rooms->count(),
            'availableCount' => $rooms->where('status', Room::STATUS_AVAILABLE)->count(),
        ]);
    }

    /** Katalog kamar (D.2). */
    public function rooms(): View
    {
        $rooms = Room::query()
            ->with('building')
            ->orderByRaw("CASE WHEN status = 'available' THEN 0 ELSE 1 END")
            ->orderBy('number')
            ->get();

        return view('public.rooms', ['rooms' => $rooms]);
    }

    /** Detail kamar (D.2, desain §3.2). */
    public function room(Room $room): View
    {
        $room->load('building');

        return view('public.room', ['room' => $room]);
    }

    /** Lokasi kost + kontak pemilik. */
    public function location(): View
    {
        return view('public.location', [
            'buildings' => Building::query()->orderBy('name')->get(),
        ]);
    }
}
