<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Facility;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class FacilityController extends Controller
{
    public function index(): View
    {
        $this->authorize('viewAny', Facility::class);

        return view('admin.facilities.index', [
            'facilities' => Facility::query()->withCount('rooms')->orderBy('name')->get(),
        ]);
    }

    public function show(Facility $facility): View
    {
        $this->authorize('view', $facility);

        return view('admin.facilities.show', ['facility' => $facility->load('rooms')]);
    }

    public function create(): View
    {
        $this->authorize('create', Facility::class);

        return view('admin.facilities.create', ['categories' => $this->categories()]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorize('create', Facility::class);

        Facility::create($this->validateFacility($request));

        return redirect()->route('admin.fasilitas.index')->with('status', 'Fasilitas ditambahkan.');
    }

    public function edit(Facility $facility): View
    {
        $this->authorize('update', $facility);

        return view('admin.facilities.edit', ['facility' => $facility, 'categories' => $this->categories()]);
    }

    public function update(Request $request, Facility $facility): RedirectResponse
    {
        $this->authorize('update', $facility);

        $facility->update($this->validateFacility($request));

        return redirect()->route('admin.fasilitas.index')->with('status', 'Fasilitas diperbarui.');
    }

    public function destroy(Facility $facility): RedirectResponse
    {
        $this->authorize('delete', $facility);

        // Pivot facility_room ikut terhapus; tidak ada data kamar/penghuni hilang.
        $facility->delete();

        return redirect()->route('admin.fasilitas.index')->with('status', 'Fasilitas dihapus.');
    }

    /** @return array<string, mixed> */
    protected function validateFacility(Request $request): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'category' => ['required', Rule::in([Facility::CATEGORY_ROOM, Facility::CATEGORY_SHARED])],
            'description' => ['nullable', 'string', 'max:1000'],
            'icon' => ['nullable', 'string', 'max:255'],
        ]);
    }

    /** @return array<int, string> */
    protected function categories(): array
    {
        return [Facility::CATEGORY_ROOM, Facility::CATEGORY_SHARED];
    }
}
