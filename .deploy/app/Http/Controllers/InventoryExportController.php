<?php

namespace App\Http\Controllers;

use App\Exports\InventorySheet;
use App\Models\Inventory;
use App\Support\CurrentProject;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\Response;

class InventoryExportController extends Controller
{
    public function __invoke(Request $request, string $type): Response
    {
        abort_unless(in_array($type, Inventory::TYPES, true), 404);

        Gate::authorize('viewAny', Inventory::class);

        $q = trim((string) $request->query('q', ''));

        $rows = Inventory::query()
            ->where('type', $type)
            ->when($q !== '', function ($query) use ($q) {
                $like = '%'.str_replace(
                    ['\\', '%', '_'],
                    ['\\\\', '\\%', '\\_'],
                    $q
                ).'%';

                $query->where('name', 'like', $like);
            })
            ->orderBy('name')
            ->get(['name', 'quantity', 'unit', 'status', 'remarks'])
            ->values()
            ->map(fn (Inventory $item, int $index) => [
                $index + 1,
                $item->name,
                $item->quantity,
                $item->unit,
                ucfirst($item->status),
                $item->remarks ?? '',
            ])
            ->all();

        $label = $type === 'tools' ? 'Tools' : 'Consumables';

        $project = app(CurrentProject::class)->get()?->name ?? 'project';

        $filename = 'inventaris-'.Str::slug($label).'-'
            .(Str::slug($project) ?: 'project').'-'
            .now()->format('Ymd').'.xlsx';

        return Excel::download(
            new InventorySheet($rows, $label),
            $filename
        );
    }
}
