<?php

namespace App\Http\Controllers;

use App\Models\Complaint;
use App\Models\Resident;
use App\Services\ComplaintService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ComplaintController extends Controller
{
    public function __construct(protected ComplaintService $complaints) {}

    /** Keluhan penghuni; kamar terisi otomatis. */
    public function index(): View
    {
        $user = auth()->user();

        $own = Complaint::query()->with(['room', 'events'])->where('user_id', $user->id)->latest()->get();

        return view('tenant.complaints.index', [
            'complaints' => $own,
            'room' => Resident::where('user_id', $user->id)->where('status', Resident::STATUS_ACTIVE)->with('room')->first()?->room,
        ]);
    }

    public function create(): View
    {
        $this->authorize('create', Complaint::class);

        $room = Resident::where('user_id', auth()->id())->where('status', Resident::STATUS_ACTIVE)->with('room')->first()?->room;

        return view('tenant.complaints.create', ['room' => $room]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorize('create', Complaint::class);

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'description' => ['required', 'string', 'max:5000'],
            // kamar TIDAK diambil dari input; kamar otomatis kamar penghuni (anti pengajuan atas kamar orang lain)
        ]);

        $this->complaints->submit($request->user(), $validated['title'], $validated['description']);

        return redirect()->route('tenant.keluhan.index')->with('status', 'Keluhan diajukan.');
    }

    /** Detail + riwayat penanganan; hanya pemilik atau admin. */
    public function show(Complaint $complaint): View
    {
        $this->authorize('view', $complaint);

        return view('tenant.complaints.show', ['complaint' => $complaint->load(['room', 'events.user', 'user', 'handledBy'])]);
    }
}
