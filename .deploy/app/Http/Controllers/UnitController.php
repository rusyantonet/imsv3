<?php

namespace App\Http\Controllers;

use App\Models\Unit;
use App\Support\CurrentProject;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class UnitController extends Controller
{
    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', Unit::class);

        $q = trim((string) $request->query('q', ''));

        $units = Unit::query()
            ->when($q !== '', function ($query) use ($q) {
                $like = '%'.str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $q).'%';
                $query->where(fn ($w) => $w->where('unit_no', 'like', $like)->orWhere('type', 'like', $like));
            })
            ->orderBy('unit_no')
            ->paginate(15, ['id', 'unit_no', 'type', 'notes', 'active'])
            ->withQueryString();

        return Inertia::render('units/Index', [
            'units' => $units,
            'filters' => ['q' => $q],
        ]);
    }

    public function create(): Response
    {
        Gate::authorize('create', Unit::class);

        return Inertia::render('units/Form', ['unit' => null]);
    }

    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('create', Unit::class);

        Unit::create($this->validated($request, null));

        return redirect()->route('units.index')->with('success', 'Unit berhasil ditambahkan.');
    }

    public function edit(Unit $unit): Response
    {
        Gate::authorize('update', $unit);

        return Inertia::render('units/Form', [
            'unit' => $unit->only(['id', 'unit_no', 'type', 'notes', 'active']),
        ]);
    }

    public function update(Request $request, Unit $unit): RedirectResponse
    {
        Gate::authorize('update', $unit);

        $unit->update($this->validated($request, $unit));

        return redirect()->route('units.index')->with('success', 'Unit berhasil diperbarui.');
    }

    public function destroy(Unit $unit): RedirectResponse
    {
        Gate::authorize('delete', $unit);

        if ($unit->installation()->exists() || $unit->replacements()->exists()) {
            return back()->with('error', 'Unit ini sudah punya data instalasi atau penggantian, jadi tidak bisa dihapus. Nonaktifkan saja.');
        }

        $unit->delete();

        return redirect()->route('units.index')->with('success', 'Unit berhasil dihapus.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request, ?Unit $unit): array
    {
        $projectId = app(CurrentProject::class)->id();

        $data = $request->validate([
            'unit_no' => [
                'required', 'string', 'max:100',
                Rule::unique('units', 'unit_no')
                    ->where('project_id', $projectId)
                    ->ignore($unit?->getKey()),
            ],
            'type' => ['nullable', 'string', 'max:100'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'active' => ['required', 'boolean'],
        ], [
            'unit_no.required' => 'Nomor unit wajib diisi.',
            'unit_no.max' => 'Nomor unit maksimal 100 karakter.',
            'unit_no.unique' => 'Nomor unit ini sudah ada di project ini.',
            'type.max' => 'Tipe maksimal 100 karakter.',
            'notes.max' => 'Catatan maksimal 2000 karakter.',
        ]);

        // kolom `type` tidak boleh NULL di database
        $data['type'] = $data['type'] ?? '';

        return $data;
    }
}
