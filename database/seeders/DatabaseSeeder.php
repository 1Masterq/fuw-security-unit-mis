<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        foreach (['System Administrator', 'Chief Security Officer', 'Supervisor', 'Guard', 'Gatekeeper', 'Student', 'Staff'] as $role) {
            Role::findOrCreate($role);
        }

        $accounts = [
            ['System Administrator', 'admin@fuw.edu.ng', 'System Administrator'],
            ['Chief Security Officer', 'cso@fuw.edu.ng', 'Chief Security Officer'],
            ['Supervisor', 'supervisor@fuw.edu.ng', 'Supervisor'],
            ['Guard', 'guard@fuw.edu.ng', 'Guard'],
            ['Gatekeeper', 'gatekeeper@fuw.edu.ng', 'Gatekeeper'],
        ];

        foreach ($accounts as [$role, $email, $name]) {
            $demoPassword = app()->environment('local') ? 'FuwSecurity@2026' : bin2hex(random_bytes(16));
            $user = User::updateOrCreate(['email' => $email], [
                'name' => $name,
                'password' => Hash::make($demoPassword),
                'is_active' => true,
                'email_verified_at' => now(),
            ]);
            $user->syncRoles([$role]);
        }
    }
}
