<?php

namespace App\Http\Controllers;

use App\Exports\UnitSheet;
use App\Models\Unit;
use App\Support\CurrentProject;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\Response;

class UnitExportController extends Controller
{
    /**
     * Unduh Master Unit sebagai Excel. Mengikuti pencarian di halaman
     * (kosong = semua unit project aktif, termasuk yang nonaktif).
     */
    public function __invoke(Request $request): Response
    {
        Gate::authorize('viewAny', Unit::class);

        $q = trim((string) $request->query('q', ''));

        $rows = Unit::query()
            ->when($q !== '', function ($query) use ($q) {
                $like = '%'.str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $q).'%';
                $query->where(fn ($w) => $w->where('unit_no', 'like', $like)->orWhere('type', 'like', $like));
            })
            ->orderBy('unit_no')
            ->get(['unit_no', 'type', 'notes', 'active'])
            ->map(fn (Unit $u) => [
                $u->unit_no,
                $u->type,
                $u->notes ?? '',
                $u->active ? 'Ya' : 'Tidak',
            ])
            ->values()
            ->all();

        $project = app(CurrentProject::class)->get()?->name ?? 'project';
        $name = 'master-unit-'.(Str::slug($project) ?: 'project').'-'.now()->format('Ymd').'.xlsx';

        return Excel::download(new UnitSheet($rows), $name);
    }
}
