<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class ProjectSelectController extends Controller
{
    public function index(Request $request): Response|RedirectResponse
    {
        $projects = $request->user()
            ->accessibleProjects()
            ->orderBy('projects.name')
            ->get(['projects.id', 'projects.name'])
            ->map(fn ($p) => ['id' => $p->id, 'name' => $p->name])
            ->values();

        if ($projects->isEmpty()) {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->withErrors([
                'username' => 'Akun Anda belum ditugaskan ke project mana pun. Hubungi administrator.',
            ]);
        }

        // Hanya satu project: langsung masuk, kecuali user sengaja ingin berganti (?switch=1)
        if ($projects->count() === 1 && ! $request->boolean('switch')) {
            $request->session()->put('current_project_id', $projects->first()['id']);

            return redirect()->intended(route('dashboard', absolute: false));
        }

        return Inertia::render('ProjectSelect', [
            'projects' => $projects,
            'currentProjectId' => $request->session()->get('current_project_id'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'project_id' => ['required', 'string'],
        ]);

        $project = $request->user()
            ->accessibleProjects()
            ->whereKey($data['project_id'])
            ->first();

        if (! $project) {
            throw ValidationException::withMessages([
                'project_id' => 'Project tidak tersedia untuk akun Anda.',
            ]);
        }

        $request->session()->put('current_project_id', $project->getKey());

        return redirect()->intended(route('dashboard', absolute: false));
    }
}
