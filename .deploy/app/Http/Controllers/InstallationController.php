<?php

namespace App\Http\Controllers;

use App\Models\Device;
use App\Models\Installation;
use App\Models\InstallationItem;
use App\Models\Unit;
use App\Services\InstallationService;
use App\Support\CurrentProject;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class InstallationController extends Controller
{
    /** Daftar unit beserta progres instalasinya. */
    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', Installation::class);

        $q = trim((string) $request->query('q', ''));
        $status = (string) $request->query('status', '');
        $totalDevices = Device::query()->where('active', true)->count();

        // jumlah device aktif berstatus terpasang pada instalasi unit
        $installedCount = DB::table('installation_items as ii')
            ->join('devices as d', 'd.id', '=', 'ii.device_id')
            ->whereColumn('ii.installation_id', 'installations.id')
            ->where('ii.status', InstallationItem::STATUS_INSTALLED)
            ->where('d.active', true)
            ->selectRaw('count(*)');

        // jumlah device aktif berstatus tidak diperlukan pada instalasi unit
        $notRequiredCount = DB::table('installation_items as ii')
            ->join('devices as d', 'd.id', '=', 'ii.device_id')
            ->whereColumn('ii.installation_id', 'installations.id')
            ->where('ii.status', InstallationItem::STATUS_NOT_REQUIRED)
            ->where('d.active', true)
            ->selectRaw('count(*)');

        $units = Unit::query()
            ->leftJoin('installations', 'installations.unit_id', '=', 'units.id')
            ->where('units.active', true)
            ->select([
                'units.id',
                'units.unit_no',
                'units.type',
                'installations.id as installation_id',
                'installations.installed_at',
            ])
            ->selectSub($installedCount, 'installed_count')
            ->selectSub($notRequiredCount, 'not_required_count')
            ->when($q !== '', function ($query) use ($q) {
                $like = '%'.str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $q).'%';
                $query->where(fn ($w) => $w->where('units.unit_no', 'like', $like)->orWhere('units.type', 'like', $like));
            })
            // Lengkap: terpasang + tidak diperlukan sudah mencakup semua device aktif
            ->when($status === 'belum', fn ($query) => $totalDevices > 0
                ? $query->havingRaw('installed_count = 0 and not_required_count < ?', [$totalDevices])
                : $query->havingRaw('installed_count = 0'))
            ->when($status === 'sebagian', fn ($query) => $totalDevices > 0
                ? $query->havingRaw('installed_count > 0 and installed_count + not_required_count < ?', [$totalDevices])
                : $query->whereRaw('1 = 0'))
            ->when($status === 'lengkap', fn ($query) => $totalDevices > 0
                ? $query->havingRaw('installed_count + not_required_count >= ?', [$totalDevices])
                : $query->whereRaw('1 = 0'))
            ->orderBy('units.unit_no')
            ->paginate(15)
            ->withQueryString();

        $units->through(fn ($u) => [
            'id' => $u->id,
            'unit_no' => $u->unit_no,
            'type' => $u->type,
            'installation_id' => $u->installation_id,
            'installed_at' => $u->installed_at,
            'installed_count' => (int) $u->installed_count,
            'not_required_count' => (int) $u->not_required_count,
        ]);

        return Inertia::render('installations/Index', [
            'units' => $units,
            'filters' => ['q' => $q, 'status' => $status],
            'totalDevices' => $totalDevices,
        ]);
    }

    /** Form instalasi satu unit (terisi jika sudah ada datanya). */
    public function form(Unit $unit): Response|RedirectResponse
    {
        Gate::authorize('viewAny', Installation::class);

        // Form hanya untuk yang berhak mengisi; lainnya diarahkan ke halaman detail
        if (! Gate::allows('create', Installation::class)) {
            return redirect()->route('installations.show', $unit);
        }

        $installation = Installation::query()
            ->with(['items', 'updater:id,name'])
            ->where('unit_id', $unit->getKey())
            ->first();

        $items = $installation?->items->keyBy('device_id') ?? collect();

        $devices = Device::query()
            ->where('active', true)
            ->orderBy('sort')
            ->orderBy('name')
            ->get()
            ->map(function (Device $d) use ($items) {
                $item = $items->get($d->getKey());

                return [
                    'id' => $d->id,
                    'name' => $d->name,
                    'need_sn' => $d->need_sn,
                    'need_photo' => $d->need_photo,
                    'item' => $item ? [
                        'status' => $item->status,
                        'serial_number' => $item->serial_number,
                        'photo_url' => $item->photo ? route('installations.photo', $item->id) : null,
                    ] : null,
                ];
            })
            ->values();

        return Inertia::render('installations/Form', [
            'unit' => $unit->only(['id', 'unit_no', 'type']),
            'installation' => $installation ? [
                'id' => $installation->id,
                'installed_at' => $installation->installed_at->format('Y-m-d'),
                'updated_by_name' => $installation->updater?->name,
                'updated_at' => $installation->updated_at?->format('d-m-Y H:i'),
            ] : null,
            'devices' => $devices,
        ]);
    }

    /** Halaman detail (hanya baca) instalasi satu unit. */
    public function show(Unit $unit): Response
    {
        Gate::authorize('viewAny', Installation::class);

        $installation = Installation::query()
            ->with(['items', 'creator:id,name', 'updater:id,name'])
            ->where('unit_id', $unit->getKey())
            ->first();

        $items = $installation?->items->keyBy('device_id') ?? collect();

        $devices = Device::query()
            ->where('active', true)
            ->orderBy('sort')
            ->orderBy('name')
            ->get()
            ->map(function (Device $d) use ($items) {
                $item = $items->get($d->getKey());

                return [
                    'id' => $d->id,
                    'name' => $d->name,
                    'need_sn' => $d->need_sn,
                    'need_photo' => $d->need_photo,
                    'recorded' => $item !== null,
                    'status' => $item?->status ?? InstallationItem::STATUS_PENDING,
                    'serial_number' => $item?->serial_number,
                    'photo_url' => $item?->photo ? route('installations.photo', $item->id) : null,
                ];
            })
            ->values();

        return Inertia::render('installations/Show', [
            'unit' => $unit->only(['id', 'unit_no', 'type', 'notes', 'active']),
            'installation' => $installation ? [
                'id' => $installation->id,
                'installed_at' => $installation->installed_at->format('d-m-Y'),
                'created_by_name' => $installation->creator?->name,
                'created_at' => $installation->created_at?->format('d-m-Y H:i'),
                'updated_by_name' => $installation->updater?->name,
                'updated_at' => $installation->updated_at?->format('d-m-Y H:i'),
            ] : null,
            'devices' => $devices,
        ]);
    }

    /** Simpan (buat atau perbarui) data instalasi satu unit. */
    public function save(Request $request, Unit $unit, InstallationService $service): RedirectResponse
    {
        Gate::authorize('create', Installation::class);

        if (! $unit->active) {
            return back()->with('error', 'Unit nonaktif, datanya tidak bisa diubah.');
        }

        $projectId = app(CurrentProject::class)->id();

        $data = $request->validate([
            'installed_at' => ['required', 'date_format:Y-m-d'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.device_id' => [
                'required', 'distinct',
                Rule::exists('devices', 'id')->where('project_id', $projectId)->where('active', true),
            ],
            'items.*.status' => ['required', Rule::in([InstallationItem::STATUS_INSTALLED, InstallationItem::STATUS_PENDING, InstallationItem::STATUS_NOT_REQUIRED])],
            'items.*.serial_number' => ['nullable', 'string', 'max:200'],
            'items.*.photo' => ['nullable', 'file', 'mimes:jpg,jpeg', 'max:5120'],
            'items.*.remove_photo' => ['nullable', 'boolean'],
        ], [
            'installed_at.required' => 'Tanggal instalasi wajib diisi.',
            'installed_at.date_format' => 'Format tanggal tidak valid.',
            'items.required' => 'Data device tidak ditemukan. Muat ulang halaman.',
            'items.*.device_id.exists' => 'Device tidak valid atau sudah nonaktif. Muat ulang halaman.',
            'items.*.status.in' => 'Status device tidak valid.',
            'items.*.serial_number.max' => 'Serial number maksimal 200 karakter.',
            'items.*.photo.mimes' => 'Foto harus berformat JPG.',
            'items.*.photo.max' => 'Ukuran foto maksimal 5 MB.',
            'items.*.photo.uploaded' => 'Foto gagal diunggah. Periksa ukuran dan jumlah foto.',
        ]);

        // Aturan lintas kolom: device terpasang wajib SN / foto bila device mewajibkan
        $devices = Device::query()->where('active', true)->get()->keyBy('id');
        $existing = Installation::query()->where('unit_id', $unit->getKey())->first()?->items->keyBy('device_id') ?? collect();

        $errors = [];
        foreach ($data['items'] as $i => $row) {
            if ($row['status'] !== InstallationItem::STATUS_INSTALLED) {
                continue;
            }

            $device = $devices->get($row['device_id']);

            if ($device->need_sn && trim((string) ($row['serial_number'] ?? '')) === '') {
                $errors["items.$i.serial_number"] = 'Serial number wajib diisi untuk device yang terpasang.';
            }

            if ($device->need_photo) {
                $oldPhoto = $existing->get($device->getKey())?->photo;
                $hasPhoto = $request->hasFile("items.$i.photo") || ($oldPhoto && empty($row['remove_photo']));

                if (! $hasPhoto) {
                    $errors["items.$i.photo"] = 'Foto wajib diunggah untuk device yang terpasang.';
                }
            }
        }

        if ($errors) {
            throw ValidationException::withMessages($errors);
        }

        $service->save($unit, $data, $request->user());

        return redirect()->route('installations.show', $unit)
            ->with('success', "Data instalasi unit {$unit->unit_no} berhasil disimpan.");
    }

    /** Hapus data instalasi satu unit beserta fotonya. */
    public function destroy(Installation $installation): RedirectResponse
    {
        Gate::authorize('delete', $installation);

        $paths = $installation->items()->whereNotNull('photo')->pluck('photo')->all();
        $unitNo = $installation->unit_no;

        DB::transaction(fn () => $installation->delete());

        Storage::disk(InstallationService::DISK)->delete($paths);

        return redirect()->route('installations.index')
            ->with('success', "Data instalasi unit {$unitNo} berhasil dihapus.");
    }

    /** Tampilkan foto (hanya untuk user yang berhak atas project-nya). */
    public function photo(InstallationItem $item): StreamedResponse
    {
        // Installation terkena pembatas project aktif: foto project lain => 404
        abort_unless(Installation::query()->whereKey($item->installation_id)->exists(), 404);

        $disk = Storage::disk(InstallationService::DISK);
        abort_unless($item->photo && $disk->exists($item->photo), 404);

        return $disk->response($item->photo, null, ['Cache-Control' => 'private, max-age=86400']);
    }
}
