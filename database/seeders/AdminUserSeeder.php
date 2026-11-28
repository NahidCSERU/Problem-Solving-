<?php

namespace Database\Seeders;

use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;

class AdminUserSeeder extends Seeder
{
    /**
     * Seed the first administrator account from config/psms.php.
     */
    public function run(): void
    {
        $adminRole = Role::where('name', 'admin')->first();

        $admin = User::firstOrCreate(
            ['email' => config('psms.admin.email')],
            [
                'name' => config('psms.admin.name'),
                'password' => config('psms.admin.password'),
                'employee_code' => 'EMP-0001',
                'designation' => 'System Administrator',
                'department' => 'Administration',
                'email_verified_at' => now(),
                'is_active' => true,
            ]
        );

        if ($adminRole) {
            $admin->roles()->syncWithoutDetaching([$adminRole->id]);
        }
    }
}
