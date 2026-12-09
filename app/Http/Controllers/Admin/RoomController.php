<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Building;
use App\Models\Room;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class RoomController extends Controller
{
    public function index(): View
    {
        $this->authorize('viewAny', Room::class);

        $rooms = Room::query()->with('building')->orderBy('number')->get();

        return view('admin.rooms.index', [
            'rooms' => $rooms,
            'roomStats' => [
                'total' => $rooms->count(),
                'available' => $rooms->where('status', Room::STATUS_AVAILABLE)->count(),
                'occupied' => $rooms->where('status', Room::STATUS_OCCUPIED)->count(),
                'booked' => $rooms->where('status', Room::STATUS_BOOKED)->count(),
                'maintenance' => $rooms->where('status', Room::STATUS_MAINTENANCE)->count(),
            ],
        ]);
    }

    public function show(Room $room): View
    {
        $this->authorize('view', $room);

        return view('admin.rooms.show', ['room' => $room->load(['building', 'activeResident'])]);
    }

    public function create(Request $request): View
    {
        $this->authorize('create', Room::class);

        $returnTo = old('return_to', $request->query('return_to', 'kamar')) === 'dashboard' ? 'dashboard' : 'kamar';

        return view('admin.rooms.create', array_merge($this->formData(), [
            'return_to' => $returnTo,
        ]));
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorize('create', Room::class);

        $validated = $this->validateRoom($request);

        $photoPath = $this->storePhoto($request);
        if ($photoPath !== null) {
            $validated['photo'] = $photoPath;
        }

        $room = Room::create($validated);
        $room->load('building');

        $returnTo = $request->input('return_to') === 'dashboard' ? 'dashboard' : 'kamar';
        $returnRoute = $returnTo === 'dashboard' ? 'admin.dashboard' : 'admin.kamar.index';

        return redirect()->route($returnRoute)
            ->with('status', 'Kamar ditambahkan.')
            ->with('room_added', [
                'building' => $room->building?->name ?? '—',
                'number' => $room->number,
                'date' => $room->available_at?->format('d/m/Y') ?? '—',
                'monthly_rent' => (float) $room->monthly_rent,
                'size' => $room->size,
                'detail_url' => route('admin.kamar.show', $room),
                'return_url' => route($returnRoute),
                'return_label' => $returnTo === 'dashboard' ? 'Dashboard' : 'Kamar',
            ]);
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

        $photoPath = $this->storePhoto($request);
        if ($photoPath !== null) {
            $validated['photo'] = $photoPath;
        }

        $room->update($validated);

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
            'statuses' => [Room::STATUS_AVAILABLE, Room::STATUS_BOOKED, Room::STATUS_OCCUPIED, Room::STATUS_MAINTENANCE],
        ];
    }

    /** @return array<string, mixed> */
    protected function validateRoom(Request $request, ?Room $room = null): array
    {
        $buildingId = $request->input('building_id');

        $validated = $request->validate([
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
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ]);

        // Foto diunggah terpisah; tidak menerima path/URL sembarang dari input.
        unset($validated['photo']);

        return $validated;
    }

    protected function storePhoto(Request $request): ?string
    {
        if (! $request->hasFile('photo')) {
            return null;
        }

        $file = $request->file('photo');
        if (! $file instanceof UploadedFile) {
            return null;
        }

        $extension = strtolower($file->extension() ?: 'jpg');
        $filename = Str::uuid()->toString().'.'.$extension;
        $directory = public_path('room-photos');

        File::ensureDirectoryExists($directory);
        $file->move($directory, $filename);

        return '/room-photos/'.$filename;
    }
}
