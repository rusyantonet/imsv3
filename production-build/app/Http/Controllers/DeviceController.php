<?php

namespace App\Http\Controllers;

use App\Models\Device;
use App\Models\InstallationItem;
use App\Models\Replacement;
use App\Support\CurrentProject;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class DeviceController extends Controller
{
    public function index(): Response
    {
        Gate::authorize('viewAny', Device::class);

        $devices = Device::query()
            ->orderBy('sort')
            ->orderBy('name')
            ->get(['id', 'name', 'need_sn', 'need_photo', 'active', 'sort']);

        return Inertia::render('devices/Index', ['devices' => $devices]);
    }

    public function create(): Response
    {
        Gate::authorize('create', Device::class);

        return Inertia::render('devices/Form', [
            'device' => null,
            'nextSort' => ((int) Device::query()->max('sort')) + 1,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('create', Device::class);

        Device::create($this->validated($request, null));

        return redirect()->route('devices.index')->with('success', 'Device berhasil ditambahkan.');
    }

    public function edit(Device $device): Response
    {
        Gate::authorize('update', $device);

        return Inertia::render('devices/Form', [
            'device' => $device->only(['id', 'name', 'need_sn', 'need_photo', 'active', 'sort']),
            'nextSort' => 0,
        ]);
    }

    public function update(Request $request, Device $device): RedirectResponse
    {
        Gate::authorize('update', $device);

        $device->update($this->validated($request, $device));

        return redirect()->route('devices.index')->with('success', 'Device berhasil diperbarui.');
    }

    public function destroy(Device $device): RedirectResponse
    {
        Gate::authorize('delete', $device);

        $dipakai = InstallationItem::where('device_id', $device->getKey())->exists()
            || Replacement::where('device_id', $device->getKey())->exists();

        if ($dipakai) {
            return back()->with('error', 'Device ini sudah dipakai di data instalasi atau penggantian, jadi tidak bisa dihapus. Nonaktifkan saja.');
        }

        $device->delete();

        return redirect()->route('devices.index')->with('success', 'Device berhasil dihapus.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request, ?Device $device): array
    {
        $projectId = app(CurrentProject::class)->id();

        return $request->validate([
            'name' => [
                'required', 'string', 'max:100',
                Rule::unique('devices', 'name')
                    ->where('project_id', $projectId)
                    ->ignore($device?->getKey()),
            ],
            'sort' => ['required', 'integer', 'min:0', 'max:9999'],
            'need_sn' => ['required', 'boolean'],
            'need_photo' => ['required', 'boolean'],
            'active' => ['required', 'boolean'],
        ], [
            'name.required' => 'Nama device wajib diisi.',
            'name.max' => 'Nama device maksimal 100 karakter.',
            'name.unique' => 'Nama device ini sudah ada di project ini.',
            'sort.required' => 'Urutan wajib diisi.',
            'sort.integer' => 'Urutan harus berupa angka bulat.',
            'sort.min' => 'Urutan minimal 0.',
            'sort.max' => 'Urutan maksimal 9999.',
        ]);
    }
}
