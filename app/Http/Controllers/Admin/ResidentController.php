<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Resident;
use App\Models\Room;
use App\Models\User;
use App\Services\BookingService;
use App\Services\ResidentService;
use App\Support\StatusLabels;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ResidentController extends Controller
{
    public const KTP_INVALID_MESSAGE = 'Tolong cek lagi data yang kamu berikan, statusnya tetap calon penghuni.';

    public function __construct(protected ResidentService $residents, protected BookingService $bookings) {}

    public function index(): View
    {
        $this->authorize('viewAny', Resident::class);

        return view('admin.residents.index', [
            'residents' => Resident::query()->with(['user', 'room.building'])->orderBy('status')->latest()->get(),
            'prospective' => User::query()
                ->where('role', User::ROLE_PROSPECTIVE)
                ->orderBy('name')
                ->get(),
            'users' => User::query()->orderBy('name')->get(),
        ]);
    }

    public function create(): View
    {
        $this->authorize('create', Resident::class);

        return view('admin.residents.create', [
            'users' => User::query()->orderBy('name')->get(),
            'rooms' => Room::query()->where('status', '!=', Room::STATUS_MAINTENANCE)->with('building')->orderBy('number')->get(),
        ]);
    }

    /** Tinjau data registrasi + KTP calon penghuni sebelum diverifikasi admin. */
    public function verify(User $user): View
    {
        $this->authorize('viewIdCard', $user);

        $idCardPath = $user->id_card_path;
        $idCardExists = $idCardPath ? Storage::disk('local')->exists($idCardPath) : false;
        $extension = $idCardPath ? strtolower(pathinfo($idCardPath, PATHINFO_EXTENSION)) : '';

        return view('admin.residents.verify', [
            'user' => $user,
            'idCardExists' => $idCardExists,
            'idCardUrl' => route('user.id-card', $user),
            'idCardDownloadUrl' => route('user.id-card.download', $user),
            'idCardImage' => in_array($extension, ['jpg', 'jpeg', 'png'], true),
            'idCardPdf' => $extension === 'pdf',
        ]);
    }

    /** Ubah peran pengguna; hanya admin; peran disinkronkan untuk operasi penghuni berikutnya. */
    public function updateRole(Request $request, User $user): RedirectResponse
    {
        $this->authorize('changeRole', $user);

        $validated = $request->validate([
            'role' => [
                'required',
                'string',
                Rule::in([User::ROLE_PROSPECTIVE, User::ROLE_TENANT, User::ROLE_ADMIN]),
            ],
        ], [
            'role.in' => 'Peran hanya calon penghuni, penghuni, atau admin.',
            'role.required' => 'Peran wajib dipilih.',
        ]);

        $user->forceFill(['role' => $validated['role']])->save();

        return redirect()
            ->route('admin.penghuni.index')
            ->with('status', 'Peran pengguna diubah menjadi '.StatusLabels::role($validated['role']).'.');
    }

    /** KTP valid: verifikasi tercatat + peran calon penghuni berubah menjadi penghuni. */
    public function ktpValid(User $user): RedirectResponse
    {
        $this->authorize('changeRole', $user);

        $idCardPath = $user->id_card_path;
        $idCardExists = $idCardPath ? Storage::disk('local')->exists($idCardPath) : false;

        if (! $idCardExists) {
            return redirect()
                ->route('admin.penghuni.verify', $user)
                ->with('invalid', self::KTP_INVALID_MESSAGE);
        }

        $user->forceFill([
            'id_card_verified_at' => now(),
            'role' => User::ROLE_TENANT,
        ])->save();

        return redirect()
            ->route('admin.penghuni.index')
            ->with('status', 'KTP valid. Peran pengguna diubah menjadi penghuni.');
    }

    /** KTP tidak valid: verifikasi dibatalkan; calon penghuni harus memeriksa datanya kembali. */
    public function ktpInvalid(User $user): RedirectResponse
    {
        $this->authorize('changeRole', $user);

        $user->forceFill(['id_card_verified_at' => null])->save();

        return redirect()
            ->route('admin.penghuni.verify', $user)
            ->with('invalid', self::KTP_INVALID_MESSAGE);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorize('create', Resident::class);

        $validated = $request->validate([
            'user_id' => ['required', 'integer', 'exists:users,id'],
            'room_id' => ['required', 'integer', 'exists:rooms,id'],
            'start_date' => ['required', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
        ]);

        /** @var User $user */
        $user = User::findOrFail($validated['user_id']);
        /** @var Room $room */
        $room = Room::findOrFail($validated['room_id']);

        $start = Carbon::parse($validated['start_date'])->startOfDay();
        $end = isset($validated['end_date']) ? Carbon::parse($validated['end_date'])->startOfDay() : $start->copy()->addMonthNoOverflow();

        DB::transaction(function () use ($user, $room, $start, $end, $validated) {
            /** @var Room $room */
            $room = Room::query()->whereKey($room->id)->lockForUpdate()->firstOrFail();

            abort_if($room->status === Room::STATUS_MAINTENANCE, 422, 'Kamar sedang perbaikan.');

            // Cek bentrok vs penghuni aktif + booking approved pada interval.
            if ($this->bookings->hasConflict($room, $start, $end, null, includePending: false)) {
                throw ValidationException::withMessages(['start_date' => 'Kamar bentrok pada periode yang dipilih.']);
            }

            $this->residents->activateManual($user, $room, $start->format('Y-m-d'), $validated['end_date'] ?? null);
        });

        return redirect()->route('admin.penghuni.index')->with('status', 'Penghuni ditambahkan.');
    }

    public function edit(Resident $resident): View
    {
        $this->authorize('update', $resident);

        return view('admin.residents.edit', ['resident' => $resident->load(['user', 'room'])]);
    }

    public function update(Request $request, Resident $resident): RedirectResponse
    {
        $this->authorize('update', $resident);

        $validated = $request->validate([
            'start_date' => ['required', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
            'exit_note' => ['nullable', 'string', 'max:1000'],
        ]);

        // Hanya field aman; status kamar/peran disinkronkan; riwayat tidak dihapus.
        DB::transaction(function () use ($resident, $validated) {
            $resident->forceFill([
                'start_date' => $validated['start_date'],
                'end_date' => $validated['end_date'] ?? null,
                'exit_note' => $validated['exit_note'] ?? null,
            ])->save();

            $this->residents->syncRoomStatus($resident->room->fresh());
        });

        return redirect()->route('admin.penghuni.index')->with('status', 'Data penghuni diperbarui.');
    }

    /** Akhiri masa tinggal; kamar & peran disinkronkan; riwayat tidak dihapus. */
    public function end(Request $request, Resident $resident): RedirectResponse
    {
        $this->authorize('update', $resident);

        $validated = $request->validate([
            'end_date' => ['nullable', 'date'],
            'exit_note' => ['nullable', 'string', 'max:1000'],
        ]);

        DB::transaction(function () use ($resident, $validated) {
            /** @var Resident $resident */
            $resident = Resident::query()->whereKey($resident->id)->lockForUpdate()->firstOrFail();

            abort_unless($resident->status === Resident::STATUS_ACTIVE, 422, 'Masa tinggal sudah berakhir.');

            $this->residents->endResidency($resident, $validated['end_date'] ?? null, $validated['exit_note'] ?? null);
        });

        return redirect()->route('admin.penghuni.index')->with('status', 'Masa tinggal diakhiri; kamar & peran disinkronkan.');
    }

    public function show(Resident $resident): View
    {
        $this->authorize('view', $resident);

        return view('admin.residents.show', ['resident' => $resident->load(['user', 'room.building'])]);
    }
}
