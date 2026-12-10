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

        $roomCount = Room::query()->count();
        $availableRooms = Room::query()->where('status', Room::STATUS_AVAILABLE);
        $availableCount = (clone $availableRooms)->count();
        $featuredRoomGroups = collect();

        if ($availableCount > 0) {
            $cheapest = (clone $availableRooms)
                ->with('building')
                ->orderBy('monthly_rent')
                ->orderBy('number')
                ->first();

            if ($cheapest) {
                $featuredRoomGroups->push(['label' => 'Harga murah', 'room' => $cheapest]);
            }

            $middle = (clone $availableRooms)
                ->with('building')
                ->orderBy('monthly_rent')
                ->orderBy('number')
                ->offset(intdiv($availableCount - 1, 2))
                ->first();

            if ($middle && ! $featuredRoomGroups->contains(fn (array $group): bool => $group['room']->is($middle))) {
                $featuredRoomGroups->push(['label' => 'Harga menengah', 'room' => $middle]);
            }

            $mostExpensive = (clone $availableRooms)
                ->with('building')
                ->orderByDesc('monthly_rent')
                ->orderBy('number')
                ->first();

            if ($mostExpensive && ! $featuredRoomGroups->contains(fn (array $group): bool => $group['room']->is($mostExpensive))) {
                $featuredRoomGroups->push(['label' => 'Harga tertinggi', 'room' => $mostExpensive]);
            }
        }

        return view('public.home', [
            'buildings' => $buildings,
            'featuredRoomGroups' => $featuredRoomGroups,
            'buildingCount' => $buildings->count(),
            'roomCount' => $roomCount,
            'availableCount' => $availableCount,
        ]);
    }

    /** Katalog kamar (D.2). */
    public function rooms(): View
    {
        $rooms = Room::query()
            ->with('building')
            ->orderByRaw("CASE WHEN status = 'available' THEN 0 ELSE 1 END")
            ->orderBy('number')
            ->orderBy('id')
            ->paginate(10)
            ->withQueryString()
            ->onEachSide(1);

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
            'buildings' => Building::query()->withCount('rooms')->orderBy('name')->get(),
        ]);
    }
}
