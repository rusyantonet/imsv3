<?php

namespace App\Http\Middleware;

use App\Support\CurrentProject;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Memastikan user punya akses ke project yang dipilih saat login,
 * lalu menetapkannya sebagai project aktif untuk global scope.
 * Pasang SETELAH middleware 'auth'.
 */
class SetCurrentProject
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        $projectId = $request->session()->get('current_project_id');

        $project = $projectId
            ? $user->accessibleProjects()->whereKey($projectId)->first()
            : null;

        if (! $project) {
            $request->session()->forget('current_project_id');

            return redirect()->route('project.select');
        }

        app(CurrentProject::class)->set($project);

        return $next($request);
    }
}
