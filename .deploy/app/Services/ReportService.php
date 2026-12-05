<?php

namespace App\Services;

use App\Models\Device;
use App\Models\Installation;
use App\Models\InstallationItem;
use App\Models\Replacement;
use App\Models\Unit;
use App\Support\CurrentProject;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;
use Throwable;

class ReportService
{
    public const STATUS_LABELS = [
        'lengkap' => 'Lengkap',
        'sebagian' => 'Sebagian',
        'belum' => 'Belum',
    ];

    public const ITEM_LABELS = [
        InstallationItem::STATUS_INSTALLED => 'Terpasang',
        InstallationItem::STATUS_PENDING => 'Pending',
        InstallationItem::STATUS_NOT_REQUIRED => 'Tidak diperlukan',
    ];

    /** Laporan semua unit: sampai batas ini foto disertakan. */
    public const PHOTO_UNIT_LIMIT = 60;

    /** Laporan semua unit: di atas batas ini PDF ditolak (minta persempit filter). */
    public const MAX_UNITS = 400;

    // Dipisah dari enum Tahap D agar laporan tidak bergantung padanya
    private const REASON_LABELS = [
        'rusak' => 'Rusak',
        'hilang' => 'Hilang',
        'upgrade' => 'Upgrade',
        'lainnya' => 'Lainnya',
        'sn_diubah' => 'SN diubah',
    ];

    public function project(): string
    {
        return app(CurrentProject::class)->get()?->name ?? '-';
    }

    public function generatedAt(): string
    {
        return now()->format('d-m-Y H:i').' '.config('app.timezone');
    }

    /**
     * Rekap semua unit aktif.
     *
     * Aturan sama dengan daftar Instalasi dan Dashboard:
     *  - target = device aktif dikurangi yang "tidak diperlukan"
     *  - Lengkap bila (terpasang + tidak diperlukan) >= jumlah device aktif
     *  - Belum bila terpasang = 0 (dan belum Lengkap), selain itu Sebagian
     *
     * @return array<string, mixed>
     */
    public function overview(): array
    {
        abort_if(app(CurrentProject::class)->id() === null, 403);

        $devices = $this->activeDevices();
        $total = $devices->count();

        $units = Unit::query()->where('active', true)->orderBy('unit_no')->get(['id', 'unit_no', 'type']);
        $installations = Installation::query()->with('items')->get()->keyBy('unit_id');

        $summary = ['lengkap' => 0, 'sebagian' => 0, 'belum' => 0];
        $rows = [];

        foreach ($units as $unit) {
            $installation = $installations->get($unit->getKey());
            $items = $installation ? $installation->items->keyBy('device_id') : collect();

            $counts = [
                InstallationItem::STATUS_INSTALLED => 0,
                InstallationItem::STATUS_PENDING => 0,
                InstallationItem::STATUS_NOT_REQUIRED => 0,
            ];
            $perDevice = [];

            foreach ($devices as $device) {
                $item = $items->get($device->getKey());
                $status = $item?->status;

                if ($status !== null && isset($counts[$status])) {
                    $counts[$status]++;
                } else {
                    $status = null;
                }

                $perDevice[$device->getKey()] = ['status' => $status, 'sn' => $item?->serial_number];
            }

            $installed = $counts[InstallationItem::STATUS_INSTALLED];
            $pending = $counts[InstallationItem::STATUS_PENDING];
            $notRequired = $counts[InstallationItem::STATUS_NOT_REQUIRED];

            if ($total > 0 && $installed + $notRequired >= $total) {
                $status = 'lengkap';
            } elseif ($installed === 0) {
                $status = 'belum';
            } else {
                $status = 'sebagian';
            }

            $summary[$status]++;

            $rows[] = [
                'id' => $unit->getKey(),
                'has_data' => $installation !== null,
                'unit_no' => $unit->unit_no,
                'type' => $unit->type,
                'installed_at' => $installation?->installed_at?->format('d-m-Y'),
                'installed' => $installed,
                'pending' => $pending,
                'not_required' => $notRequired,
                'unrecorded' => max(0, $total - $installed - $pending - $notRequired),
                'target' => max(0, $total - $notRequired),
                'status' => $status,
                'status_label' => self::STATUS_LABELS[$status],
                'devices' => $perDevice,
            ];
        }

        return [
            'project' => $this->project(),
            'generated' => $this->generatedAt(),
            'devices' => $devices
                ->map(fn (Device $d) => ['id' => $d->getKey(), 'name' => $d->name, 'need_sn' => (bool) $d->need_sn])
                ->values()
                ->all(),
            'rows' => $rows,
            'summary' => $summary + ['total' => count($rows)],
        ];
    }

    /**
     * Riwayat penggantian (seluruh project, atau satu unit).
     *
     * @return array<int, array<string, mixed>>
     */
    public function replacements(?string $unitId = null): array
    {
        return Replacement::query()
            ->with('creator:id,name')
            ->when($unitId !== null, fn ($q) => $q->where('unit_id', $unitId))
            ->orderByDesc('replaced_at')
            ->orderByDesc('created_at')
            ->get()
            ->map(fn (Replacement $r) => $this->mapReplacement($r))
            ->values()
            ->all();
    }

    /**
     * Data laporan satu unit; null jika unit belum punya data instalasi.
     *
     * @return array<string, mixed>|null
     */
    public function unitDetail(Unit $unit): ?array
    {
        $installation = Installation::query()
            ->with(['items', 'creator:id,name', 'updater:id,name'])
            ->where('unit_id', $unit->getKey())
            ->first();

        if (! $installation) {
            return null;
        }

        $replacements = Replacement::query()
            ->with('creator:id,name')
            ->where('unit_id', $unit->getKey())
            ->orderByDesc('replaced_at')
            ->orderByDesc('created_at')
            ->get();

        return $this->makeUnitDetail($unit, $installation, $this->activeDevices(), $replacements, true, 560, 72)
            + ['project' => $this->project(), 'generated' => $this->generatedAt()];
    }

    /**
     * Laporan detail banyak unit sekaligus (untuk satu PDF gabungan).
     * Hanya unit yang punya data instalasi yang dilaporkan.
     * Pencarian dan status memakai aturan yang sama dengan daftar Instalasi.
     *
     * @return array<string, mixed>
     */
    public function allUnitDetails(string $q = '', string $status = ''): array
    {
        $overview = $this->overview();
        $needle = mb_strtolower(trim($q));

        $matched = array_values(array_filter($overview['rows'], function (array $r) use ($needle, $status) {
            if ($status !== '' && $r['status'] !== $status) {
                return false;
            }

            return $needle === ''
                || str_contains(mb_strtolower($r['unit_no']), $needle)
                || str_contains(mb_strtolower((string) $r['type']), $needle);
        }));

        $withData = array_values(array_filter($matched, fn (array $r) => $r['has_data']));
        $count = count($withData);

        $summary = ['lengkap' => 0, 'sebagian' => 0, 'belum' => 0];
        foreach ($matched as $r) {
            $summary[$r['status']]++;
        }

        $result = [
            'project' => $this->project(),
            'generated' => $this->generatedAt(),
            'filter' => [
                'q' => trim($q),
                'status' => $status !== '' ? (self::STATUS_LABELS[$status] ?? null) : null,
            ],
            'matched' => count($matched),
            'reported' => $count,
            'without_data' => count($matched) - $count,
            'summary' => $summary,
            'too_many' => $count > self::MAX_UNITS,
            'max_units' => self::MAX_UNITS,
            'photos_included' => $count <= self::PHOTO_UNIT_LIMIT,
            'photo_unit_limit' => self::PHOTO_UNIT_LIMIT,
            'unit_list' => array_map(fn (array $r) => [
                'unit_no' => $r['unit_no'],
                'type' => $r['type'],
                'status' => $r['status'],
                'status_label' => $r['status_label'],
                'has_data' => $r['has_data'],
            ], $matched),
            'units' => [],
        ];

        if ($count === 0 || $result['too_many']) {
            return $result;
        }

        $withPhotos = $result['photos_included'];
        $ids = array_column($withData, 'id');

        $units = Unit::query()->whereIn('id', $ids)->get()->keyBy('id');
        $installations = Installation::query()
            ->with(['items', 'creator:id,name', 'updater:id,name'])
            ->whereIn('unit_id', $ids)
            ->get()
            ->keyBy('unit_id');
        $replacements = Replacement::query()
            ->with('creator:id,name')
            ->whereIn('unit_id', $ids)
            ->orderByDesc('replaced_at')
            ->orderByDesc('created_at')
            ->get()
            ->groupBy('unit_id');
        $devices = $this->activeDevices();

        foreach ($withData as $r) {
            $unit = $units->get($r['id']);
            $installation = $installations->get($r['id']);

            if (! $unit || ! $installation) {
                continue;
            }

            $result['units'][] = $this->makeUnitDetail(
                $unit,
                $installation,
                $devices,
                $replacements->get($r['id'], collect()),
                $withPhotos,
                $withPhotos ? 360 : 0,
                65,
            );
        }

        return $result;
    }

    /**
     * Susun data laporan satu unit dari data yang sudah dimuat.
     *
     * @param  Collection<int, Device>  $devices
     * @param  Collection<int, Replacement>  $replacements
     * @return array<string, mixed>
     */
    private function makeUnitDetail(
        Unit $unit,
        Installation $installation,
        Collection $devices,
        Collection $replacements,
        bool $withPhotos,
        int $thumbMax,
        int $quality,
    ): array {
        $total = $devices->count();
        $items = $installation->items->keyBy('device_id');

        $installed = 0;
        $notRequired = 0;
        $rows = [];

        foreach ($devices as $device) {
            $item = $items->get($device->getKey());
            $status = $item?->status;

            if (! in_array($status, array_keys(self::ITEM_LABELS), true)) {
                $status = null;
            }
            if ($status === InstallationItem::STATUS_INSTALLED) {
                $installed++;
            }
            if ($status === InstallationItem::STATUS_NOT_REQUIRED) {
                $notRequired++;
            }

            $path = $item?->photo;
            $thumb = $withPhotos ? $this->thumbnail($path, $thumbMax, $quality) : null;

            $rows[] = [
                'name' => $device->name,
                'need_sn' => (bool) $device->need_sn,
                'status_key' => $status ?? 'none',
                'status_label' => $status !== null ? self::ITEM_LABELS[$status] : 'Belum dicatat',
                'sn' => $item?->serial_number,
                'photo' => $thumb,
                'photo_skipped' => ! $withPhotos && (bool) $path,
                'photo_missing' => $withPhotos && (bool) $path && $thumb === null,
            ];
        }

        if ($total > 0 && $installed + $notRequired >= $total) {
            $status = 'lengkap';
        } elseif ($installed === 0) {
            $status = 'belum';
        } else {
            $status = 'sebagian';
        }

        return [
            'unit' => ['unit_no' => $unit->unit_no, 'type' => $unit->type],
            'installation' => [
                'installed_at' => $installation->installed_at?->format('d-m-Y'),
                'created_at' => $installation->created_at?->format('d-m-Y H:i'),
                'created_by' => $installation->creator?->name,
                'updated_at' => $installation->updated_at?->format('d-m-Y H:i'),
                'updated_by' => $installation->updater?->name,
            ],
            'progress' => ['installed' => $installed, 'target' => max(0, $total - $notRequired), 'not_required' => $notRequired],
            'status_label' => self::STATUS_LABELS[$status],
            'status' => $status,
            'rows' => $rows,
            'replacements' => $replacements->map(fn (Replacement $r) => $this->mapReplacement($r))->values()->all(),
        ];
    }

    /** @return array<string, mixed> */
    private function mapReplacement(Replacement $r): array
    {
        return [
            'date' => $r->replaced_at?->format('d-m-Y'),
            'unit_no' => $r->unit_no,
            'device' => $r->device_name,
            'old_sn' => $r->old_sn,
            'new_sn' => $r->new_sn,
            'reason' => self::REASON_LABELS[$r->reason] ?? ($r->reason ?: '-'),
            'note' => $r->note,
            'by' => $r->creator?->name,
        ];
    }

    /** @return Collection<int, Device> */
    private function activeDevices(): Collection
    {
        return Device::query()
            ->where('active', true)
            ->orderBy('sort')
            ->orderBy('name')
            ->get(['id', 'name', 'need_sn']);
    }

    /** Foto privat dikecilkan lalu disematkan sebagai data URI (PDF tidak bisa membaca disk privat). */
    private function thumbnail(?string $path, int $max = 560, int $quality = 72): ?string
    {
        if (! $path || $max <= 0) {
            return null;
        }

        try {
            $disk = Storage::disk(InstallationService::DISK);

            if (! $disk->exists($path)) {
                return null;
            }

            $binary = $disk->get($path);
            if ($binary === null || $binary === '') {
                return null;
            }

            $info = @getimagesizefromstring($binary);
            if ($info === false || ($info[0] * $info[1]) > 25_000_000) {
                return null; // terlalu besar untuk didekode dengan aman
            }

            $source = @imagecreatefromstring($binary);
            if ($source === false) {
                return null;
            }

            $w = imagesx($source);
            $h = imagesy($source);
            $scale = min(1, $max / max($w, $h));
            $nw = max(1, (int) round($w * $scale));
            $nh = max(1, (int) round($h * $scale));

            $target = imagecreatetruecolor($nw, $nh);
            imagefill($target, 0, 0, imagecolorallocate($target, 255, 255, 255));
            imagecopyresampled($target, $source, 0, 0, 0, 0, $nw, $nh, $w, $h);

            ob_start();
            imagejpeg($target, null, $quality);
            $jpeg = (string) ob_get_clean();

            return 'data:image/jpeg;base64,'.base64_encode($jpeg);
        } catch (Throwable) {
            return null;
        }
    }
}
