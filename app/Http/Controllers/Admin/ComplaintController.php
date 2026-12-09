<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Complaint;
use App\Services\ComplaintService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ComplaintController extends Controller
{
    public function __construct(protected ComplaintService $complaints) {}

    public function index(): View
    {
        $this->authorize('viewAny', Complaint::class);

        $complaints = Complaint::query()->with(['room', 'user', 'handledBy', 'events'])->latest()->get();

        return view('admin.complaints.index', [
            'complaints' => $complaints,
            'complaintStats' => [
                'total' => $complaints->count(),
                'submitted' => $complaints->where('status', Complaint::STATUS_SUBMITTED)->count(),
                'processing' => $complaints->where('status', Complaint::STATUS_PROCESSING)->count(),
                'resolved' => $complaints->where('status', Complaint::STATUS_RESOLVED)->count(),
            ],
        ]);
    }

    public function show(Complaint $complaint): View
    {
        $this->authorize('view', $complaint);

        return view('admin.complaints.show', ['complaint' => $complaint->load(['room', 'user', 'handledBy', 'events.user'])]);
    }

    /** Update status Diajukan→Diproses→Selesai + catatan penanganan; event; konfirmasi. */
    public function update(Request $request, Complaint $complaint): RedirectResponse
    {
        $this->authorize('update', $complaint);

        $validated = $request->validate([
            'status' => ['required', Rule::in([Complaint::STATUS_SUBMITTED, Complaint::STATUS_PROCESSING, Complaint::STATUS_RESOLVED])],
            'handling_note' => ['nullable', 'string', 'max:2000'],
        ]);

        $this->complaints->updateStatus($complaint, $request->user(), $validated['status'], $validated['handling_note'] ?? null);

        return redirect()->route('admin.keluhan.index')->with('status', 'Keluhan diperbarui.');
    }
}
