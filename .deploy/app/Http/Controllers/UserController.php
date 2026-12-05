<?php

namespace App\Http\Controllers;

use App\Enums\Role;
use App\Models\Project;
use App\Models\User;
use App\Policies\UserPolicy;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class UserController extends Controller
{
    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', User::class);

        $actor = $request->user();
        $q = trim((string) $request->query('q', ''));
        $role = (string) $request->query('role', '');
        $own = $this->scopeProjectIds($actor);

        $users = User::query()
            ->with('projects')
            ->when(! $actor->isAdmin(), fn ($query) => $query
                ->whereIn('role', [Role::Engineer->value, Role::Viewer->value])
                ->whereHas('projects', fn ($p) => $p->whereIn('projects.id', $own)))
            ->when($q !== '', function ($query) use ($q) {
                $like = '%'.str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $q).'%';
                $query->where(fn ($w) => $w->where('name', 'like', $like)->orWhere('username', 'like', $like));
            })
            ->when($role !== '' && Role::tryFrom($role) !== null, fn ($query) => $query->where('role', $role))
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        $users->through(function (User $u) use ($actor, $own) {
            $projects = $u->projects;

            // Manager hanya melihat project miliknya sendiri
            if (! $actor->isAdmin()) {
                $projects = $projects->whereIn('id', $own);
            }

            return [
                'id' => $u->getKey(),
                'name' => $u->name,
                'username' => $u->username,
                'role' => $u->role->value,
                'role_label' => ucfirst($u->role->value),
                'active' => (bool) $u->active,
                'projects' => $projects->pluck('name')->values()->all(),
                'is_self' => $actor->is($u),
                'can_edit' => Gate::allows('update', $u),
                'can_delete' => Gate::allows('delete', $u),
            ];
        });

        return Inertia::render('users/Index', [
            'users' => $users,
            'filters' => ['q' => $q, 'role' => $role],
            'roles' => $this->roleOptions($actor),
        ]);
    }

    public function create(Request $request): Response
    {
        Gate::authorize('create', User::class);

        $actor = $request->user();

        return Inertia::render('users/Form', [
            'user' => null,
            'roles' => $this->roleOptions($actor),
            'projects' => $this->projectOptions($actor),
            'isSelf' => false,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('create', User::class);

        $data = $this->validated($request, $request->user(), null);

        DB::transaction(function () use ($data) {
            $user = User::create([
                'name' => $data['name'],
                'username' => $data['username'],
                'password' => $data['password'],
                'role' => $data['role'],
                'active' => $data['active'],
            ]);

            if ($data['sync'] !== null) {
                $user->projects()->sync($data['sync']);
            }
        });

        return redirect()->route('users.index')->with('success', "Pengguna {$data['username']} berhasil ditambahkan.");
    }

    public function edit(Request $request, User $user): Response
    {
        Gate::authorize('update', $user);

        $actor = $request->user();
        $own = $this->scopeProjectIds($actor)->all();
        $assigned = $user->projects()->pluck('projects.id')->all();

        return Inertia::render('users/Form', [
            'user' => [
                'id' => $user->getKey(),
                'name' => $user->name,
                'username' => $user->username,
                'role' => $user->role->value,
                'active' => (bool) $user->active,
                'project_ids' => array_values($actor->isAdmin() ? $assigned : array_intersect($assigned, $own)),
            ],
            'roles' => $this->roleOptions($actor),
            'projects' => $this->projectOptions($actor),
            'isSelf' => $actor->is($user),
        ]);
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        Gate::authorize('update', $user);

        $actor = $request->user();
        $isSelf = $actor->is($user);
        $data = $this->validated($request, $actor, $user);

        $wasActive = (bool) $user->active;
        $passwordChanged = ! empty($data['password']);

        DB::transaction(function () use ($user, $data, $passwordChanged) {
            $attributes = [
                'name' => $data['name'],
                'username' => $data['username'],
                'role' => $data['role'],
                'active' => $data['active'],
            ];

            if ($passwordChanged) {
                $attributes['password'] = $data['password'];
                $user->setRememberToken(Str::random(60));
            }

            $user->update($attributes);

            if ($data['sync'] !== null) {
                $user->projects()->sync($data['sync']);
            }
        });

        // Password diganti atau akun dinonaktifkan: tutup sesi aktifnya (kecuali sesi sendiri)
        if (! $isSelf && ($passwordChanged || ($wasActive && ! $data['active']))) {
            DB::table('sessions')->where('user_id', $user->getKey())->delete();
        }

        return redirect()->route('users.index')->with('success', "Pengguna {$user->username} berhasil diperbarui.");
    }

    public function destroy(User $user): RedirectResponse
    {
        Gate::authorize('delete', $user);

        if ($this->isLastActiveAdmin($user)) {
            return back()->with('error', 'Admin aktif terakhir tidak bisa dihapus.');
        }

        if ($this->hasAuthoredRecords($user)) {
            return back()->with('error', 'Pengguna ini tercatat sebagai pembuat atau pengubah data, jadi tidak bisa dihapus. Nonaktifkan saja.');
        }

        $username = $user->username;

        DB::transaction(fn () => $user->delete());
        DB::table('sessions')->where('user_id', $user->getKey())->delete();

        return redirect()->route('users.index')->with('success', "Pengguna {$username} berhasil dihapus.");
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request, User $actor, ?User $target): array
    {
        $request->merge(['username' => Str::lower(trim((string) $request->input('username')))]);

        $assignable = array_map(fn (Role $r) => $r->value, app(UserPolicy::class)->assignableRoles($actor));
        $allowed = $this->scopeProjectIds($actor)->all();
        $isSelf = $target !== null && $actor->is($target);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'username' => [
                'required', 'string', 'min:3', 'max:100', 'regex:/^[A-Za-z0-9._-]+$/',
                Rule::unique('users', 'username')->ignore($target?->getKey()),
            ],
            'password' => [$target ? 'nullable' : 'required', 'string', 'min:8', 'max:100'],
            'role' => ['required', Rule::in($assignable)],
            'active' => ['required', 'boolean'],
            'project_ids' => ['nullable', 'array'],
            'project_ids.*' => ['string', Rule::in($allowed)],
        ], [
            'name.required' => 'Nama wajib diisi.',
            'name.max' => 'Nama maksimal 150 karakter.',
            'username.required' => 'Username wajib diisi.',
            'username.min' => 'Username minimal 3 karakter.',
            'username.max' => 'Username maksimal 100 karakter.',
            'username.regex' => 'Username hanya boleh berisi huruf, angka, titik, garis bawah, dan strip.',
            'username.unique' => 'Username ini sudah dipakai.',
            'password.required' => 'Password wajib diisi.',
            'password.min' => 'Password minimal 8 karakter.',
            'password.max' => 'Password maksimal 100 karakter.',
            'role.required' => 'Pilih peran.',
            'role.in' => 'Peran tidak valid untuk Anda.',
            'project_ids.*.in' => 'Ada project yang tidak boleh Anda tetapkan.',
        ]);

        // Mengubah akun sendiri: peran dan status tidak boleh berubah
        $role = $isSelf ? $target->role->value : $data['role'];
        $active = $isSelf ? (bool) $target->active : (bool) $data['active'];

        // Admin aktif terakhir tidak boleh diturunkan atau dinonaktifkan
        if ($target !== null && $target->role === Role::Admin && $target->active
            && ($role !== Role::Admin->value || ! $active)
            && ! User::query()->where('role', Role::Admin->value)->where('active', true)->whereKeyNot($target->getKey())->exists()
        ) {
            throw ValidationException::withMessages([
                ($role !== Role::Admin->value ? 'role' : 'active') => 'Harus ada minimal satu Admin aktif. Jadikan pengguna lain Admin lebih dulu.',
            ]);
        }

        // Project: Admin tidak memerlukan penugasan. Manager hanya mengubah project miliknya;
        // project di luar jangkauannya dipertahankan.
        $sync = null;
        if ($role !== Role::Admin->value) {
            $requested = array_values(array_unique($data['project_ids'] ?? []));
            $current = $target ? $target->projects()->pluck('projects.id')->all() : [];

            $final = $actor->isAdmin()
                ? $requested
                : array_values(array_unique(array_merge(array_diff($current, $allowed), $requested)));

            if ($final === []) {
                throw ValidationException::withMessages(['project_ids' => 'Pilih minimal satu project.']);
            }

            $sync = $final;
        }

        return [
            'name' => $data['name'],
            'username' => $data['username'],
            'password' => $data['password'] ?? null,
            'role' => $role,
            'active' => $active,
            'sync' => $sync,
        ];
    }

    private function isLastActiveAdmin(User $user): bool
    {
        return $user->role === Role::Admin
            && $user->active
            && ! User::query()->where('role', Role::Admin->value)->where('active', true)->whereKeyNot($user->getKey())->exists();
    }

    /** Tabel mentah dipakai agar pembatas project aktif tidak menyembunyikan data project lain. */
    private function hasAuthoredRecords(User $user): bool
    {
        $id = $user->getKey();

        return DB::table('installations')->where(fn ($q) => $q->where('created_by', $id)->orWhere('updated_by', $id))->exists()
            || DB::table('replacements')->where('created_by', $id)->exists()
            || DB::table('guides')->where('updated_by', $id)->exists();
    }

    /** Project yang boleh dikelola actor: Admin = semua, Manager = miliknya. */
    private function scopeProjectIds(User $actor): Collection
    {
        return $actor->isAdmin()
            ? Project::query()->pluck('id')
            : $actor->projects()->pluck('projects.id');
    }

    /** @return array<int, array{value: string, label: string}> */
    private function roleOptions(User $actor): array
    {
        return array_map(
            fn (Role $r) => ['value' => $r->value, 'label' => ucfirst($r->value)],
            app(UserPolicy::class)->assignableRoles($actor),
        );
    }

    /** @return array<int, array{id: string, name: string, active: bool}> */
    private function projectOptions(User $actor): array
    {
        $query = $actor->isAdmin() ? Project::query() : $actor->projects();

        return $query
            ->orderBy('projects.name')
            ->get(['projects.id', 'projects.name', 'projects.active'])
            ->map(fn ($p) => ['id' => $p->id, 'name' => $p->name, 'active' => (bool) $p->active])
            ->values()
            ->all();
    }
}
