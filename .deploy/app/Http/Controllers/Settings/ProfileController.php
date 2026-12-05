<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Http\Requests\Settings\ProfileUpdateRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ProfileController extends Controller
{
    /**
     * Halaman profil: nama bisa diubah, data akun lain hanya ditampilkan.
     */
    public function edit(Request $request): Response
    {
        $user = $request->user();

        return Inertia::render('settings/Profile', [
            'account' => [
                'name' => $user->name,
                'username' => $user->username,
                'role_label' => ucfirst($user->role->value),
                'is_admin' => $user->isAdmin(),
                'projects' => $user->isAdmin()
                    ? []
                    : $user->projects()->orderBy('projects.name')->pluck('projects.name')->values()->all(),
            ],
        ]);
    }

    /**
     * Simpan perubahan nama. Hanya field hasil validasi (name) yang diproses.
     */
    public function update(ProfileUpdateRequest $request): RedirectResponse
    {
        $request->user()->update($request->validated());

        return to_route('profile.edit')->with('success', 'Profil berhasil disimpan.');
    }
}
