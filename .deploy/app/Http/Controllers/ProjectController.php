<?php

namespace App\Http\Controllers;

use App\Models\Project;
use App\Support\CurrentProject;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class ProjectController extends Controller
{
    private const DATA_TABLES = ['units', 'devices', 'installations', 'replacements'];

    public function index(): Response
    {
        Gate::authorize('viewAny', Project::class);

        $projects = Project::query()->withCount('users')->orderBy('name')->get();
        $ids = $projects->pluck('id');
        $current = app(CurrentProject::class)->id();

        // Tabel mentah: pembatas project aktif tidak berlaku, jadi semua project terhitung
        $counts = [];
        foreach (self::DATA_TABLES as $table) {
            $counts[$table] = DB::table($table)
                ->whereIn('project_id', $ids)
                ->groupBy('project_id')
                ->selectRaw('project_id, count(*) as n')
                ->pluck('n', 'project_id');
        }

        return Inertia::render('projects/Index', [
            'projects' => $projects->map(fn (Project $p) => [
                'id' => $p->getKey(),
                'name' => $p->name,
                'active' => (bool) $p->active,
                'is_current' => $p->getKey() === $current,
                'users' => (int) $p->users_count,
                'units' => (int) ($counts['units'][$p->getKey()] ?? 0),
                'devices' => (int) ($counts['devices'][$p->getKey()] ?? 0),
                'installations' => (int) ($counts['installations'][$p->getKey()] ?? 0),
                'replacements' => (int) ($counts['replacements'][$p->getKey()] ?? 0),
            ])->values(),
        ]);
    }

    public function create(): Response
    {
        Gate::authorize('create', Project::class);

        return Inertia::render('projects/Form', ['project' => null]);
    }

    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('create', Project::class);

        $data = $this->validated($request, null);

        Project::create($data);

        return redirect()->route('projects.index')->with('success', "Project {$data['name']} berhasil ditambahkan.");
    }

    public function edit(Project $project): Response
    {
        Gate::authorize('update', $project);

        return Inertia::render('projects/Form', [
            'project' => $project->only(['id', 'name', 'active']),
        ]);
    }

    public function update(Request $request, Project $project): RedirectResponse
    {
        Gate::authorize('update', $project);

        $data = $this->validated($request, $project);

        // Minimal satu project harus tetap aktif
        if ($project->active && ! $data['active'] && Project::query()->where('active', true)->count() <= 1) {
            throw ValidationException::withMessages([
                'active' => 'Minimal satu project harus tetap aktif.',
            ]);
        }

        $project->update($data);

        return redirect()->route('projects.index')->with('success', "Project {$project->name} berhasil diperbarui.");
    }

    public function destroy(Project $project): RedirectResponse
    {
        Gate::authorize('delete', $project);

        if ($project->getKey() === app(CurrentProject::class)->id()) {
            return back()->with('error', 'Project yang sedang Anda pakai tidak bisa dihapus. Ganti ke project lain dulu.');
        }

        foreach (self::DATA_TABLES as $table) {
            if (DB::table($table)->where('project_id', $project->getKey())->exists()) {
                return back()->with('error', 'Project ini sudah punya data (unit, device, instalasi, atau penggantian), jadi tidak bisa dihapus. Nonaktifkan saja.');
            }
        }

        if ($project->active && Project::query()->where('active', true)->count() <= 1) {
            return back()->with('error', 'Minimal satu project harus tetap aktif.');
        }

        $name = $project->name;
        $project->delete();

        return redirect()->route('projects.index')->with('success', "Project {$name} berhasil dihapus.");
    }

    /**
     * @return array{name: string, active: bool}
     */
    private function validated(Request $request, ?Project $project): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150', Rule::unique('projects', 'name')->ignore($project?->getKey())],
            'active' => ['required', 'boolean'],
        ], [
            'name.required' => 'Nama project wajib diisi.',
            'name.max' => 'Nama project maksimal 150 karakter.',
            'name.unique' => 'Nama project ini sudah ada.',
        ]);

        return ['name' => trim($data['name']), 'active' => (bool) $data['active']];
    }
}
