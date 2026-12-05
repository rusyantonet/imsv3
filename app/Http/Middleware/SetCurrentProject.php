<?php

namespace App\Http\Middleware;

use App\Support\CurrentProject;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Menolak akun nonaktif, memastikan user punya akses ke project yang dipilih
 * saat login, lalu menetapkannya sebagai project aktif untuk global scope.
 * Pasang SETELAH middleware 'auth'.
 */
class SetCurrentProject
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user->active) {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->with('error', 'Akun Anda dinonaktifkan. Hubungi administrator.');
        }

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
