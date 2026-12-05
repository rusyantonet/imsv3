<?php

namespace App\Http\Controllers;

use App\Models\Inventory;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class InventoryController extends Controller
{
    public function index(Request $request, string $type): Response
    {
        $this->validateType($type);
        Gate::authorize('viewAny', Inventory::class);

        $q = trim((string) $request->query('q', ''));

        $inventories = Inventory::query()
            ->where('type', $type)
            ->when($q !== '', function ($query) use ($q) {
                $like = '%' . str_replace(
                    ['\\', '%', '_'],
                    ['\\\\', '\\%', '\\_'],
                    $q
                ) . '%';

                $query->where('name', 'like', $like);
            })
            ->orderBy('name')
            ->paginate(15, [
                'id',
                'name',
                'quantity',
                'unit',
                'status',
                'remarks',
            ])
            ->withQueryString();

        return Inertia::render('inventories/Index', [
            'type' => $type,
            'label' => $this->label($type),
            'inventories' => $inventories,
            'filters' => ['q' => $q],
            'permissions' => [
                'canCreate' => Gate::allows('create', Inventory::class),
                'canUpdate' => Gate::allows('update', Inventory::class),
                'canDelete' => Gate::allows('delete', Inventory::class),
            ],
        ]);
    }

    public function create(string $type): Response
    {
        $this->validateType($type);
        Gate::authorize('create', Inventory::class);

        return Inertia::render('inventories/Form', [
            'type' => $type,
            'label' => $this->label($type),
            'inventory' => null,
            'units' => Inventory::UNITS,
            'statuses' => Inventory::STATUSES,
        ]);
    }

    public function store(Request $request, string $type): RedirectResponse
    {
        $this->validateType($type);
        Gate::authorize('create', Inventory::class);

        Inventory::create($this->validated($request, $type));

        return redirect()
            ->route('inventories.index', $type)
            ->with('success', $this->label($type) . ' berhasil ditambahkan.');
    }

    public function edit(string $type, Inventory $inventory): Response
    {
        $this->validateType($type);
        Gate::authorize('update', $inventory);
        abort_unless($inventory->type === $type, 404);

        return Inertia::render('inventories/Form', [
            'type' => $type,
            'label' => $this->label($type),
            'inventory' => $inventory->only([
                'id',
                'name',
                'quantity',
                'unit',
                'status',
                'remarks',
            ]),
            'units' => Inventory::UNITS,
            'statuses' => Inventory::STATUSES,
        ]);
    }

    public function update(
        Request $request,
        string $type,
        Inventory $inventory
    ): RedirectResponse {
        $this->validateType($type);
        Gate::authorize('update', $inventory);
        abort_unless($inventory->type === $type, 404);

        $inventory->update($this->validated($request, $type));

        return redirect()
            ->route('inventories.index', $type)
            ->with('success', $this->label($type) . ' berhasil diperbarui.');
    }

    public function destroy(string $type, Inventory $inventory): RedirectResponse
    {
        $this->validateType($type);
        Gate::authorize('delete', $inventory);
        abort_unless($inventory->type === $type, 404);

        $inventory->delete();

        return redirect()
            ->route('inventories.index', $type)
            ->with('success', $this->label($type) . ' berhasil dihapus.');
    }

    private function validated(Request $request, string $type): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'quantity' => ['required', 'integer', 'min:0'],
            'unit' => ['required', Rule::in(Inventory::UNITS)],
            'status' => ['required', Rule::in(Inventory::STATUSES)],
            'remarks' => ['nullable', 'string', 'max:2000'],
        ], [
            'name.required' => 'Nama wajib diisi.',
            'name.max' => 'Nama maksimal 150 karakter.',
            'quantity.required' => 'Jumlah wajib diisi.',
            'quantity.integer' => 'Jumlah harus berupa bilangan bulat.',
            'quantity.min' => 'Jumlah tidak boleh kurang dari 0.',
            'unit.in' => 'Satuan harus ea atau set.',
            'status.in' => 'Status tidak valid.',
            'remarks.max' => 'Keterangan maksimal 2000 karakter.',
        ]) + ['type' => $type];
    }

    private function validateType(string $type): void
    {
        abort_unless(in_array($type, Inventory::TYPES, true), 404);
    }

    private function label(string $type): string
    {
        return $type === 'tools' ? 'Tools' : 'Consumables';
    }
}
