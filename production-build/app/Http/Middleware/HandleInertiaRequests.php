<?php

namespace App\Http\Middleware;

use App\Models\Guide;
use App\Models\Installation;
use App\Models\Project;
use App\Models\Replacement;
use App\Models\Unit;
use App\Models\User;
use App\Support\CurrentProject;
use Illuminate\Foundation\Inspiring;
use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that's loaded on the first page visit.
     *
     * @var string
     */
    protected $rootView = 'app';

    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        [$message, $author] = str(Inspiring::quotes()->random())->explode('-');

        return [
            ...parent::share($request),
            'name' => config('app.name'),
            'quote' => ['message' => trim($message), 'author' => trim($author)],
            'auth' => [
                'user' => $request->user(),
            ],
            // Fungsi (closure): dihitung saat respons dibuat, setelah project aktif ditetapkan
            'project' => fn () => app(CurrentProject::class)->get()?->only(['id', 'name']),
            'can' => fn () => $this->abilities($request),
            'flash' => fn () => [
                'success' => $request->session()->get('success'),
                'error' => $request->session()->get('error'),
            ],
        ];
    }

    /**
     * Hak akses untuk menampilkan/menyembunyikan menu dan tombol.
     * Keamanan sebenarnya tetap ada di Policy pada sisi server.
     *
     * @return array<string, bool>
     */
    protected function abilities(Request $request): array
    {
        $user = $request->user();

        if (! $user) {
            return [];
        }

        return [
            'writeInstall' => $user->can('create', Installation::class),
            'deleteInstall' => $user->can('delete', Installation::class),
            'writeReplacement' => $user->can('create', Replacement::class),
            'deleteReplacement' => $user->can('delete', Replacement::class),
            'manageMaster' => $user->can('viewAny', Unit::class),
            'manageUsers' => $user->can('viewAny', User::class),
            'manageProjects' => $user->can('viewAny', Project::class),
            'manageGuides' => $user->can('create', Guide::class),
        ];
    }
}
