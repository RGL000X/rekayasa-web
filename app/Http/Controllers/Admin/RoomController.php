<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Building;
use App\Models\Facility;
use App\Models\Room;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class RoomController extends Controller
{
    public function index(): View
    {
        $this->authorize('viewAny', Room::class);

        return view('admin.rooms.index', [
            'rooms' => Room::query()->with('building')->orderBy('number')->get(),
        ]);
    }

    public function show(Room $room): View
    {
        $this->authorize('view', $room);

        return view('admin.rooms.show', ['room' => $room->load(['building', 'facilities', 'activeResident'])]);
    }

    public function create(): View
    {
        $this->authorize('create', Room::class);

        return view('admin.rooms.create', $this->formData());
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorize('create', Room::class);

        $validated = $this->validateRoom($request);

        $room = Room::create($validated);

        // Fasilitas kamar dari pivot; bukan mass-assignment ke model kamar.
        $room->facilities()->sync($request->input('facilities', []));

        return redirect()->route('admin.kamar.index')->with('status', 'Kamar ditambahkan.');
    }

    public function edit(Room $room): View
    {
        $this->authorize('update', $room);

        return view('admin.rooms.edit', array_merge($this->formData(), ['room' => $room]));
    }

    public function update(Request $request, Room $room): RedirectResponse
    {
        $this->authorize('update', $room);

        $validated = $this->validateRoom($request, $room);

        $room->update($validated);
        $room->facilities()->sync($request->input('facilities', []));

        return redirect()->route('admin.kamar.index')->with('status', 'Kamar diperbarui.');
    }

    public function destroy(Room $room): RedirectResponse
    {
        $this->authorize('delete', $room);

        // Lindungi data: kamar berpenghuni/terbooking tidak boleh dihapus; riwayat tidak dihapus.
        abort_if($room->isInUse(), 422, 'Kamar berpenghuni/terbooking tidak boleh dihapus.');

        $room->delete();

        return redirect()->route('admin.kamar.index')->with('status', 'Kamar dihapus.');
    }

    /** @return array<string, mixed> */
    protected function formData(): array
    {
        return [
            'buildings' => Building::query()->orderBy('name')->get(),
            'facilities' => Facility::query()->orderBy('name')->get(),
            'statuses' => [Room::STATUS_AVAILABLE, Room::STATUS_BOOKED, Room::STATUS_OCCUPIED, Room::STATUS_MAINTENANCE],
        ];
    }

    /** @return array<string, mixed> */
    protected function validateRoom(Request $request, ?Room $room = null): array
    {
        $buildingId = $request->input('building_id');

        return $request->validate([
            'building_id' => ['required', 'integer', 'exists:buildings,id'],
            'number' => [
                'required', 'string', 'max:50',
                Rule::unique('rooms', 'number')
                    ->where(fn ($query) => $query->where('building_id', $buildingId))
                    ->ignore($room?->id),
            ],
            'floor' => ['required', 'integer', 'min:1'],
            'size' => ['required', 'string', 'max:50'],
            'monthly_rent' => ['required', 'numeric', 'min:0'],
            'status' => ['required', Rule::in([
                Room::STATUS_AVAILABLE, Room::STATUS_BOOKED, Room::STATUS_OCCUPIED, Room::STATUS_MAINTENANCE,
            ])],
            'available_at' => ['nullable', 'date'],
            'description' => ['nullable', 'string', 'max:2000'],
            'photo' => ['nullable', 'string', 'max:2048'],
            'terms' => ['nullable', 'string', 'max:1000'],
            'facilities' => ['nullable', 'array'],
            'facilities.*' => ['integer', 'exists:facilities,id'],
        ]);
    }
}
