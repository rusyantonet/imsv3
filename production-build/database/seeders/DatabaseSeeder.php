<?php

namespace Database\Seeders;

use App\Enums\Role;
use App\Models\Project;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    /**
     * Membuat satu project dan satu akun Admin.
     * Password dibuat acak dan ditampilkan sekali di terminal.
     * Device dan unit diisi lewat halaman Master setelah login.
     */
    public function run(): void
    {
        Project::firstOrCreate(['name' => 'Project Pertama']);

        if (User::where('username', 'admin')->exists()) {
            $this->command->warn('User admin sudah ada, dilewati.');

            return;
        }

        $password = Str::password(16, symbols: false);

        User::create([
            'username' => 'admin',
            'name' => 'Administrator',
            'password' => $password, // di-hash otomatis oleh cast 'hashed'
            'role' => Role::Admin,
            'active' => true,
        ]);

        $this->command->info("Admin dibuat. Username: admin | Password: {$password}");
        $this->command->warn('Catat password ini dan segera ganti setelah login.');
    }
}
