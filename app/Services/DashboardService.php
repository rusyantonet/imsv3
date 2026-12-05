<?php

namespace App\Services;

use App\Models\Device;
use App\Models\InstallationItem;
use App\Models\Replacement;
use App\Models\Unit;
use App\Support\CurrentProject;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

class DashboardService
{
    private const TREND_MAX_DAYS = 1095; // batas aman ~3 tahun
    private const SPARK_DAYS = 14;
    private const GROWTH_DAYS = 7;

    /**
     * Ringkasan dashboard untuk project aktif.
     *
     * Aturan Not Required (sama dengan daftar Instalasi):
     *  - target device = unit aktif dikurangi yang "tidak diperlukan"
     *  - unit Lengkap bila (terpasang + tidak diperlukan) >= jumlah device aktif
     *  - unit Belum bila terpasang = 0 (dan belum Lengkap), selain itu Sebagian ("Pending")
     *
     * @return array<string, mixed>
     */
    public function summary(): array
    {
        $projectId = app(CurrentProject::class)->id();
        abort_if($projectId === null, 403);

        $devices = Device::query()
            ->where('active', true)
            ->orderBy('sort')
            ->orderBy('name')
            ->get(['id', 'name']);

        $totalDevices = $devices->count();

        // Jumlah device aktif per status pada instalasi satu unit
        $countByStatus = fn (string $status) => DB::table('installation_items as ii')
            ->join('devices as d', 'd.id', '=', 'ii.device_id')
            ->whereColumn('ii.installation_id', 'installations.id')
            ->where('ii.status', $status)
            ->where('d.active', true)
            ->selectRaw('count(*)');

        $units = Unit::query()
            ->leftJoin('installations', 'installations.unit_id', '=', 'units.id')
            ->where('units.active', true)
            ->select(['units.id', 'installations.installed_at', 'units.created_at as unit_created_at'])
            ->selectSub($countByStatus(InstallationItem::STATUS_INSTALLED), 'installed_count')
            ->selectSub($countByStatus(InstallationItem::STATUS_NOT_REQUIRED), 'not_required_count')
            ->get();

        $totalUnits = $units->count();
        $unitStatus = ['lengkap' => 0, 'sebagian' => 0, 'belum' => 0];
        $rows = []; // [status, installed_at|null, tanggal_masuk_unit]

        foreach ($units as $u) {
            $installed = (int) $u->installed_count;
            $done = $installed + (int) $u->not_required_count;

            if ($totalDevices > 0 && $done >= $totalDevices) {
                $status = 'lengkap';
            } elseif ($installed === 0) {
                $status = 'belum';
            } else {
                $status = 'sebagian';
            }

            $unitStatus[$status]++;

            $rows[] = [
                $status,
                $u->installed_at ? substr((string) $u->installed_at, 0, 10) : null,
                substr((string) $u->unit_created_at, 0, 10),
            ];
        }

        $series = $this->series($rows);

        $cards = [];
        foreach (['lengkap', 'sebagian', 'belum'] as $key) {
            $cards[$key] = ['value' => $unitStatus[$key]] + $series['cards'][$key];
        }

        // Progres per device (tabel mentah: filter project dilakukan eksplisit)
        $counts = DB::table('installation_items as ii')
            ->join('installations as i', 'i.id', '=', 'ii.installation_id')
            ->join('units as u', 'u.id', '=', 'i.unit_id')
            ->where('i.project_id', $projectId)
            ->where('u.project_id', $projectId)
            ->where('u.active', true)
            ->whereIn('ii.device_id', $devices->pluck('id'))
            ->groupBy('ii.device_id', 'ii.status')
            ->selectRaw('ii.device_id, ii.status, count(*) as n')
            ->get()
            ->groupBy('device_id');

        $sumInstalled = 0;
        $sumTarget = 0;

        $deviceRows = $devices->map(function (Device $d) use ($counts, $totalUnits, &$sumInstalled, &$sumTarget) {
            $by = $counts->get($d->getKey(), collect())->pluck('n', 'status');

            $installed = (int) ($by[InstallationItem::STATUS_INSTALLED] ?? 0);
            $pending = (int) ($by[InstallationItem::STATUS_PENDING] ?? 0);
            $notRequired = (int) ($by[InstallationItem::STATUS_NOT_REQUIRED] ?? 0);

            $target = max(0, $totalUnits - $notRequired);
            $unrecorded = max(0, $totalUnits - $installed - $pending - $notRequired);

            $percent = $target > 0
                ? min(100, (int) round($installed / $target * 100))
                : ($notRequired > 0 ? 100 : 0);

            $sumInstalled += $installed;
            $sumTarget += $target;

            return [
                'id' => $d->getKey(),
                'name' => $d->name,
                'installed' => $installed,
                'pending' => $pending,
                'not_required' => $notRequired,
                'unrecorded' => $unrecorded,
                'target' => $target,
                'percent' => $percent,
            ];
        })->values()->all();

        $overallPercent = $sumTarget > 0 ? min(100, (int) round($sumInstalled / $sumTarget * 100)) : 0;

        // Device paling sering diganti (semua alasan, termasuk SN diubah otomatis)
        $topReplaced = Replacement::query()
            ->select('device_name', DB::raw('count(*) as total'))
            ->groupBy('device_name')
            ->orderByDesc('total')
            ->orderBy('device_name')
            ->limit(5)
            ->get()
            ->map(fn ($r) => ['name' => $r->device_name, 'total' => (int) $r->total])
            ->values()
            ->all();

        return [
            'totals' => [
                'units' => $totalUnits,
                'devices' => $totalDevices,
                'replacements' => Replacement::query()->count(),
            ],
            'unitStatus' => $unitStatus,
            'cards' => $cards,
            'trend' => $series['trend'],
            'overall' => ['installed' => $sumInstalled, 'target' => $sumTarget, 'percent' => $overallPercent],
            'devices' => $deviceRows,
            'topReplaced' => $topReplaced,
        ];
    }

    /**
     * Deret harian untuk sparkline, indikator pertumbuhan, dan tren.
     *
     * PENTING: tidak ada riwayat perubahan status, jadi sumbu waktu memakai
     * tanggal instalasi (installations.installed_at) dari status unit SAAT INI.
     * Hasilnya perkiraan, bukan rekaman historis yang sebenarnya.
     *
     * @param  array<int, array{0: string, 1: ?string, 2: string}>  $rows
     * @return array{cards: array<string, array<string, mixed>>, trend: array<string, mixed>}
     */
    private function series(array $rows): array
    {
        $today = CarbonImmutable::today();
        $todayStr = $today->toDateString();
        $limit = $today->addDay()->toDateString(); // toleransi beda zona waktu

        $usable = [];
        foreach ($rows as $r) {
            if ($r[1] !== null && $r[1] <= $limit) {
                $usable[] = $r[1];
            }
        }

        $endStr = $usable ? max(max($usable), $todayStr) : $todayStr;
        $end = CarbonImmutable::parse($endStr)->startOfDay();

        $trendStart = CarbonImmutable::parse($usable ? min($usable) : $endStr)->startOfDay();
        $cap = $end->subDays(self::TREND_MAX_DAYS - 1);
        if ($trendStart->lessThan($cap)) {
            $trendStart = $cap;
        }

        // Deret internal minimal 14 hari agar sparkline dan pembanding 7 hari selalu ada
        $sparkStart = $end->subDays(self::SPARK_DAYS - 1);
        $internalStart = $trendStart->lessThan($sparkStart) ? $trendStart : $sparkStart;

        $dates = [];
        $idx = [];
        for ($d = $internalStart; $d->lessThanOrEqualTo($end); $d = $d->addDay()) {
            $key = $d->toDateString();
            $idx[$key] = count($dates);
            $dates[] = $key;
        }

        $n = count($dates);
        $first = $dates[0];
        $last = $dates[$n - 1];

        $incL = array_fill(0, $n, 0); // Lengkap
        $incP = array_fill(0, $n, 0); // Pending (sebagian)
        $incE = array_fill(0, $n, 0); // unit sudah "masuk" (ada)

        // Sebelum awal deret -> dihitung di indeks 0; setelah akhir -> diabaikan
        $place = fn (string $date) => $date < $first ? 0 : ($date > $last ? null : $idx[$date]);

        foreach ($rows as [$status, $installedAt, $created]) {
            $entry = ($installedAt !== null && $installedAt < $created) ? $installedAt : $created;
            $e = $place($entry);
            if ($e !== null) {
                $incE[$e]++;
            }

            if ($installedAt !== null && ($status === 'lengkap' || $status === 'sebagian')) {
                $i = $place($installedAt);
                if ($i !== null) {
                    if ($status === 'lengkap') {
                        $incL[$i]++;
                    } else {
                        $incP[$i]++;
                    }
                }
            }
        }

        $cum = function (array $inc): array {
            $sum = 0;
            foreach ($inc as $k => $v) {
                $sum += $v;
                $inc[$k] = $sum;
            }

            return $inc;
        };

        $cL = $cum($incL);
        $cP = $cum($incP);
        $cE = $cum($incE);

        $terinstal = [];
        $belum = [];
        for ($k = 0; $k < $n; $k++) {
            $terinstal[$k] = $cL[$k] + $cP[$k];
            $belum[$k] = max(0, $cE[$k] - $terinstal[$k]); // sisa unit belum terinstal
        }

        $card = function (array $s) use ($n): array {
            $cur = $s[$n - 1];
            $prev = $s[$n - 1 - self::GROWTH_DAYS];
            $delta = $cur - $prev;

            return [
                'delta' => $delta,
                'percent' => $prev > 0 ? round($delta / $prev * 100, 1) : null,
                'spark' => array_slice($s, -self::SPARK_DAYS),
            ];
        };

        $offset = $idx[$trendStart->toDateString()];

        return [
            'cards' => [
                'lengkap' => $card($cL),
                'sebagian' => $card($cP),
                'belum' => $card($belum),
            ],
            'trend' => $usable
                ? [
                    'dates' => array_slice($dates, $offset),
                    'values' => array_slice($terinstal, $offset),
                    'today_total' => $terinstal[$n - 1],
                ]
                : ['dates' => [], 'values' => [], 'today_total' => 0],
        ];
    }
}
