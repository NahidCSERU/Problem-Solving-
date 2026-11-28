<?php

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\Role;
use Illuminate\Database\Seeder;

class RoleSeeder extends Seeder
{
    /**
     * Seed the built-in administrator and employee roles.
     */
    public function run(): void
    {
        $admin = Role::updateOrCreate(
            ['name' => 'admin'],
            [
                'label' => 'Administrator',
                'description' => 'Full access, including employee, role and permission management.',
                'is_system' => true,
            ]
        );

        $employee = Role::updateOrCreate(
            ['name' => 'employee'],
            [
                'label' => 'Employee',
                'description' => 'Can browse problems, submit new ones and maintain a learned list.',
                'is_system' => true,
            ]
        );

        $admin->permissions()->sync(Permission::query()->pluck('id')->all());

        $employee->permissions()->sync(
            Permission::query()
                ->whereIn('name', [
                    'problems.view',
                    'problems.create',
                    'problems.edit',
                    'problems.learn',
                ])
                ->pluck('id')
                ->all()
        );
    }
}
