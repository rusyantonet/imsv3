<?php

namespace App\Http\Controllers;

use App\Exports\InstallationReportExport;
use App\Models\Installation;
use App\Models\Unit;
use App\Services\ReportService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\Response;

class ReportController extends Controller
{
    /** PDF rekap semua unit (ringkasan + tabel). Tidak lagi memiliki tombol di halaman Instalasi. */
    public function installationsPdf(ReportService $reports): Response
    {
        Gate::authorize('viewAny', Installation::class);

        $data = $reports->overview();

        return Pdf::loadView('reports.overview', $data)
            ->setPaper('a4', 'portrait')
            ->download($this->filename('rekap-instalasi', $data['project'], 'pdf'));
    }

    /** Excel dua sheet: Instalasi dan Penggantian. */
    public function installationsXlsx(ReportService $reports): Response
    {
        Gate::authorize('viewAny', Installation::class);

        $overview = $reports->overview();
        $replacements = $reports->replacements();

        return Excel::download(
            new InstallationReportExport($overview, $replacements),
            $this->filename('instalasi', $overview['project'], 'xlsx'),
        );
    }

    /** PDF gabungan: laporan detail semua unit yang punya data (mengikuti pencarian dan filter). */
    public function unitsPdf(Request $request, ReportService $reports): Response|RedirectResponse
    {
        Gate::authorize('viewAny', Installation::class);

        $q = trim((string) $request->query('q', ''));
        $status = (string) $request->query('status', '');
        if (! array_key_exists($status, ReportService::STATUS_LABELS)) {
            $status = '';
        }

        $back = array_filter(['q' => $q, 'status' => $status], fn ($v) => $v !== '');

        $this->raiseLimits();

        $data = $reports->allUnitDetails($q, $status);

        if ($data['too_many']) {
            return redirect()->route('installations.index', $back)->with('error',
                "Ada {$data['reported']} unit yang punya data, terlalu banyak untuk satu PDF (maksimal {$data['max_units']}). "
                .'Persempit dengan pencarian atau filter status, lalu unduh lagi.');
        }

        if ($data['reported'] === 0) {
            return redirect()->route('installations.index', $back)->with('error',
                'Tidak ada unit yang punya data instalasi untuk dilaporkan'.($back ? ' (sesuai pencarian/filter saat ini).' : '.'));
        }

        return Pdf::loadView('reports.units-all', $data)
            ->setPaper('a4', 'portrait')
            ->download($this->filename('detail-instalasi', $data['project'], 'pdf'));
    }

    /** PDF satu unit (dengan foto dan riwayat penggantian). */
    public function unitPdf(Unit $unit, ReportService $reports): Response|RedirectResponse
    {
        Gate::authorize('viewAny', Installation::class);

        $data = $reports->unitDetail($unit);

        if ($data === null) {
            return redirect()->route('installations.show', $unit)
                ->with('error', 'Unit ini belum punya data instalasi, jadi belum ada yang bisa dilaporkan.');
        }

        return Pdf::loadView('reports.unit', $data)
            ->setPaper('a4', 'portrait')
            ->download($this->filename('unit-'.Str::slug($unit->unit_no), $data['project'], 'pdf'));
    }

    /** Beri ruang waktu/memori untuk PDF besar (diabaikan diam-diam bila hosting melarang). */
    private function raiseLimits(): void
    {
        @set_time_limit(300);

        $current = (string) ini_get('memory_limit');
        if ($current !== '' && $current !== '-1' && $this->toBytes($current) < 512 * 1024 * 1024) {
            @ini_set('memory_limit', '512M');
        }
    }

    private function toBytes(string $value): int
    {
        $value = trim($value);
        $number = (int) $value;

        return match (strtolower(substr($value, -1))) {
            'g' => $number * 1024 ** 3,
            'm' => $number * 1024 ** 2,
            'k' => $number * 1024,
            default => $number,
        };
    }

    private function filename(string $prefix, string $project, string $ext): string
    {
        $slug = Str::slug($project) ?: 'project';

        return "{$prefix}-{$slug}-".now()->format('Ymd').".{$ext}";
    }
}
