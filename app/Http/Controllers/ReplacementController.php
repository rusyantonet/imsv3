<?php

namespace App\Http\Controllers;

use App\Enums\ReplacementReason;
use App\Models\Device;
use App\Models\Installation;
use App\Models\InstallationItem;
use App\Models\Replacement;
use App\Models\Unit;
use App\Services\InstallationService;
use App\Services\ReplacementService;
use App\Support\CurrentProject;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReplacementController extends Controller
{
    /** Riwayat penggantian. */
    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', Replacement::class);

        $q = trim((string) $request->query('q', ''));
        $reason = (string) $request->query('reason', '');

        $rows = Replacement::query()
            ->with('creator:id,name')
            ->when($q !== '', function ($query) use ($q) {
                $like = '%'.str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $q).'%';
                $query->where(fn ($w) => $w
                    ->where('unit_no', 'like', $like)
                    ->orWhere('device_name', 'like', $like)
                    ->orWhere('old_sn', 'like', $like)
                    ->orWhere('new_sn', 'like', $like));
            })
            ->when($reason !== '' && ReplacementReason::tryFrom($reason) !== null, fn ($query) => $query->where('reason', $reason))
            ->orderByDesc('replaced_at')
            ->orderByDesc('created_at')
            ->paginate(15)
            ->withQueryString();

        $rows->through(fn (Replacement $r) => [
            'id' => $r->id,
            'replaced_at' => $r->replaced_at->format('d-m-Y'),
            'unit_no' => $r->unit_no,
            'device_name' => $r->device_name,
            'old_sn' => $r->old_sn,
            'new_sn' => $r->new_sn,
            'reason' => ReplacementReason::tryFrom($r->reason)?->label() ?? ($r->reason ?: '-'),
            'reason_value' => $r->reason,
            'note' => $r->note,
            'photo_url' => $r->photo ? route('replacements.photo', $r->id) : null,
            'by' => $r->creator?->name,
        ]);

        return Inertia::render('replacements/Index', [
            'rows' => $rows,
            'filters' => ['q' => $q, 'reason' => $reason],
            'reasons' => $this->reasonOptions(all: true),
        ]);
    }

    /** Form pencatatan penggantian. */
    public function create(Request $request): Response
    {
        Gate::authorize('create', Replacement::class);

        $units = Unit::query()
            ->where('active', true)
            ->orderBy('unit_no')
            ->get(['id', 'unit_no', 'type']);

        $unitId = (string) $request->query('unit', '');
        $unit = $unitId !== '' ? Unit::query()->where('active', true)->find($unitId) : null;

        // Hanya device berstatus Terpasang yang bisa diganti
        $devices = collect();
        if ($unit) {
            $installation = Installation::query()->where('unit_id', $unit->getKey())->first();

            if ($installation) {
                $devices = InstallationItem::query()
                    ->join('devices', 'devices.id', '=', 'installation_items.device_id')
                    ->where('installation_items.installation_id', $installation->getKey())
                    ->where('installation_items.status', InstallationItem::STATUS_INSTALLED)
                    ->where('devices.active', true)
                    ->orderBy('devices.sort')
                    ->orderBy('devices.name')
                    ->get(['installation_items.device_id', 'devices.name', 'devices.need_sn', 'installation_items.serial_number'])
                    ->map(fn ($r) => [
                        'id' => $r->device_id,
                        'name' => $r->name,
                        'need_sn' => (bool) $r->need_sn,
                        'serial_number' => $r->serial_number,
                    ])
                    ->values();
            }
        }

        return Inertia::render('replacements/Form', [
            'units' => $units->map(fn ($u) => $u->only(['id', 'unit_no', 'type']))->values(),
            'unit' => $unit?->only(['id', 'unit_no', 'type']),
            'devices' => $devices,
            'reasons' => $this->reasonOptions(all: false),
            'presetDevice' => (string) $request->query('device', ''),
        ]);
    }

    public function store(Request $request, ReplacementService $service): RedirectResponse
    {
        Gate::authorize('create', Replacement::class);

        $projectId = app(CurrentProject::class)->id();

        $data = $request->validate([
            'unit_id' => ['required', Rule::exists('units', 'id')->where('project_id', $projectId)->where('active', true)],
            'device_id' => ['required', Rule::exists('devices', 'id')->where('project_id', $projectId)->where('active', true)],
            // sampai besok: toleran terhadap beda zona waktu antara server dan pengguna
            'replaced_at' => ['required', 'date_format:Y-m-d', 'before_or_equal:tomorrow'],
            'reason' => ['required', Rule::in(array_map(fn (ReplacementReason $r) => $r->value, ReplacementReason::selectable()))],
            'new_sn' => ['nullable', 'string', 'max:200'],
            'note' => ['nullable', 'string', 'max:2000'],
            'photo' => ['nullable', 'file', 'mimes:jpg,jpeg', 'max:5120'],
        ], [
            'unit_id.required' => 'Pilih unit.',
            'unit_id.exists' => 'Unit tidak valid atau nonaktif.',
            'device_id.required' => 'Pilih device.',
            'device_id.exists' => 'Device tidak valid atau nonaktif.',
            'replaced_at.required' => 'Tanggal penggantian wajib diisi.',
            'replaced_at.date_format' => 'Format tanggal tidak valid.',
            'replaced_at.before_or_equal' => 'Tanggal penggantian tidak boleh di masa depan.',
            'reason.required' => 'Pilih alasan penggantian.',
            'reason.in' => 'Alasan tidak valid.',
            'new_sn.max' => 'Serial number maksimal 200 karakter.',
            'note.max' => 'Catatan maksimal 2000 karakter.',
            'photo.mimes' => 'Foto harus berformat JPG.',
            'photo.max' => 'Ukuran foto maksimal 5 MB.',
            'photo.uploaded' => 'Foto gagal diunggah. Periksa ukuran foto.',
        ]);

        $unit = Unit::query()->findOrFail($data['unit_id']);
        $device = Device::query()->findOrFail($data['device_id']);

        $service->replace($unit, $device, $data, $request->file('photo'), $request->user());

        return redirect()->route('replacements.index')
            ->with('success', "Penggantian {$device->name} pada unit {$unit->unit_no} berhasil dicatat.");
    }

    public function destroy(Replacement $replacement): RedirectResponse
    {
        Gate::authorize('delete', $replacement);

        $path = $replacement->photo;
        $replacement->delete();

        if ($path) {
            Storage::disk(InstallationService::DISK)->delete($path);
        }

        return redirect()->route('replacements.index')->with('success', 'Catatan penggantian berhasil dihapus.');
    }

    /** Tampilkan foto (hanya untuk user yang berhak atas project-nya). */
    public function photo(Replacement $replacement): StreamedResponse
    {
        // Replacement terkena pembatas project aktif: milik project lain => 404 saat pencarian
        $disk = Storage::disk(InstallationService::DISK);
        abort_unless($replacement->photo && $disk->exists($replacement->photo), 404);

        return $disk->response($replacement->photo, null, ['Cache-Control' => 'private, max-age=86400']);
    }

    /**
     * @return array<int, array{value: string, label: string}>
     */
    private function reasonOptions(bool $all): array
    {
        $cases = $all ? ReplacementReason::cases() : ReplacementReason::selectable();

        return array_map(fn (ReplacementReason $r) => ['value' => $r->value, 'label' => $r->label()], $cases);
    }
}
