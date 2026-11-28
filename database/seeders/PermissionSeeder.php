<?php

namespace Database\Seeders;

use App\Models\Permission;
use Illuminate\Database\Seeder;

class PermissionSeeder extends Seeder
{
    /**
     * Permission name => [label, group].
     *
     * The first five entries are the problem CRUD (and learned list)
     * permissions used by the problem routes.
     *
     * @var array<string, array{0: string, 1: string}>
     */
    public const PERMISSIONS = [
        'problems.view' => ['View problems', 'Problems'],
        'problems.create' => ['Create problems', 'Problems'],
        'problems.edit' => ['Edit problems', 'Problems'],
        'problems.delete' => ['Delete problems', 'Problems'],
        'problems.learn' => ['Manage own learned list', 'Problems'],
        'users.view' => ['View employees', 'Employees'],
        'users.manage' => ['Manage employees', 'Employees'],
        'roles.manage' => ['Manage roles & permissions', 'Administration'],
        'projects.view' => ['View every project', 'Projects'],
        'projects.create' => ['Create projects', 'Projects'],
        'projects.edit' => ['Edit projects', 'Projects'],
        'projects.delete' => ['Delete projects', 'Projects'],
        'projects.members' => ['Manage project members & roles', 'Projects'],
        'projects.categories' => ['Manage project categories', 'Projects'],
    ];

    /**
     * Seed the application's permissions.
     */
    public function run(): void
    {
        foreach (self::PERMISSIONS as $name => [$label, $group]) {
            Permission::updateOrCreate(
                ['name' => $name],
                ['label' => $label, 'group' => $group]
            );
        }
    }
}
