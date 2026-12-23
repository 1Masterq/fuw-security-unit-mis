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
            ['System Administrator', 'admin@fuw.edu.ng', 'System Administrator', 'ADMIN_PASSWORD'],
            ['Chief Security Officer', 'cso@fuw.edu.ng', 'Chief Security Officer', 'CSO_PASSWORD'],
            ['Supervisor', 'supervisor@fuw.edu.ng', 'Supervisor', 'SUPERVISOR_PASSWORD'],
            ['Guard', 'guard@fuw.edu.ng', 'Guard', 'GUARD_PASSWORD'],
            ['Gatekeeper', 'gatekeeper@fuw.edu.ng', 'Gatekeeper', 'GATEKEEPER_PASSWORD'],
        ];

        // Runs on every deploy. An existing account only changes when its password variable is set.
        foreach ($accounts as [$role, $email, $name, $variable]) {
            $password = env($variable) ?: null;
            $initial = $password ?? (app()->environment('local') ? 'FuwSecurity@2026' : bin2hex(random_bytes(16)));
            $user = User::firstOrCreate(['email' => $email], [
                'name' => $name,
                'password' => Hash::make($initial),
                'is_active' => true,
                'email_verified_at' => now(),
            ]);
            if ($user->wasRecentlyCreated) {
                $user->syncRoles([$role]);
            } elseif ($password !== null && !Hash::check($password, $user->password)) {
                $user->forceFill(['password' => Hash::make($password), 'remember_token' => null])->save();
            }
        }
    }
}
