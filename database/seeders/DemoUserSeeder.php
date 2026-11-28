<?php

namespace Database\Seeders;

use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class DemoUserSeeder extends Seeder
{
    /**
     * Password used by every demo account. Change it after signing in.
     */
    public const PASSWORD = 'password';

    /**
     * Create one demo account per role that exists in the database.
     *
     * The seeder is idempotent: it matches accounts by their demo email and
     * never resets an existing account's details or other roles. It is meant
     * for development and demo environments only.
     */
    public function run(): void
    {
        if (app()->environment('production')) {
            $this->command?->warn('DemoUserSeeder is skipped in production.');

            return;
        }

        $rows = [];

        Role::query()->orderBy('id')->each(function (Role $role) use (&$rows) {
            $email = 'demo.'.Str::slug($role->name, '.').'@psms.local';

            $user = User::firstOrCreate(
                ['email' => $email],
                [
                    'name' => 'Demo '.$role->label,
                    'employee_code' => 'EMP-DEMO-'.$role->getKey(),
                    'designation' => $role->label,
                    'department' => 'Demo accounts',
                    'password' => self::PASSWORD,
                    'is_active' => true,
                    'email_verified_at' => now(),
                ]
            );

            $user->roles()->syncWithoutDetaching([$role->getKey()]);

            $rows[] = [$email, $role->label, $user->wasRecentlyCreated ? 'created' : 'already existed'];
        });

        $this->command?->table(['Email', 'Role', 'Status'], $rows);
        $this->command?->info('Demo accounts use the password: '.self::PASSWORD);
    }
}
