<?php

namespace Tests\Feature;

use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RolePermissionManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
    }

    private function admin(): User
    {
        return User::where('email', config('psms.admin.email'))->firstOrFail();
    }

    public function test_the_role_create_and_edit_screens_render_with_the_permission_matrix(): void
    {
        $admin = $this->admin();
        $role = Role::where('name', 'employee')->firstOrFail();

        $this->actingAs($admin)
            ->get(route('admin.roles.create'))
            ->assertOk()
            ->assertSee('Add a role')
            ->assertSee('problems.view');

        $this->actingAs($admin)
            ->get(route('admin.roles.edit', $role))
            ->assertOk()
            ->assertSee('Edit Employee')
            ->assertSee('problems.view');
    }

    public function test_administrators_can_create_a_custom_role_with_permissions(): void
    {
        $viewPermission = Permission::where('name', 'problems.view')->firstOrFail();

        $this->actingAs($this->admin())->post(route('admin.roles.store'), [
            'label' => 'Support Lead',
            'description' => 'Leads the support desk.',
            'permissions' => [$viewPermission->id],
        ])->assertRedirect(route('admin.roles.index'));

        $role = Role::where('name', 'support_lead')->firstOrFail();

        $this->assertSame('Support Lead', $role->label);
        $this->assertFalse($role->is_system);
        $this->assertTrue($role->permissions->contains($viewPermission));
    }

    public function test_a_custom_role_grants_its_permissions_to_assigned_users(): void
    {
        $permission = Permission::where('name', 'problems.view')->firstOrFail();
        $role = Role::create(['name' => 'auditor', 'label' => 'Auditor']);

        $this->actingAs($this->admin())
            ->put(route('admin.roles.update', $role), [
                'label' => 'Auditor',
                'permissions' => [$permission->id],
            ])->assertRedirect(route('admin.roles.index'));

        $user = User::factory()->create();
        $user->roles()->attach($role);

        $this->assertTrue($user->fresh()->hasPermission('problems.view'));
        $this->actingAs($user->fresh())->get(route('problems.index'))->assertOk();
    }

    public function test_built_in_roles_cannot_be_deleted(): void
    {
        $role = Role::where('name', 'admin')->firstOrFail();

        $this->actingAs($this->admin())
            ->delete(route('admin.roles.destroy', $role))
            ->assertSessionHas('error');

        $this->assertModelExists($role);
    }

    public function test_roles_still_assigned_to_employees_cannot_be_deleted(): void
    {
        $role = Role::create(['name' => 'auditor', 'label' => 'Auditor']);
        $user = User::factory()->create();
        $user->roles()->attach($role);

        $this->actingAs($this->admin())
            ->delete(route('admin.roles.destroy', $role))
            ->assertSessionHas('error');

        $this->assertModelExists($role);
    }

    public function test_administrators_can_create_and_delete_custom_permissions(): void
    {
        $this->actingAs($this->admin())->post(route('admin.permissions.store'), [
            'name' => 'problems.archive',
            'label' => 'Archive problems',
            'group' => 'Problems',
        ])->assertRedirect(route('admin.permissions.index'));

        $permission = Permission::where('name', 'problems.archive')->firstOrFail();

        $this->actingAs($this->admin())
            ->delete(route('admin.permissions.destroy', $permission))
            ->assertRedirect(route('admin.permissions.index'));

        $this->assertModelMissing($permission);
    }

    public function test_core_permissions_cannot_be_deleted(): void
    {
        $permission = Permission::where('name', 'problems.view')->firstOrFail();

        $this->actingAs($this->admin())
            ->delete(route('admin.permissions.destroy', $permission))
            ->assertSessionHas('error');

        $this->assertModelExists($permission);
    }

    public function test_employees_cannot_manage_roles(): void
    {
        $employee = User::factory()->create();
        $employee->roles()->attach(Role::where('name', 'employee')->firstOrFail());

        $this->actingAs($employee->fresh())->get(route('admin.roles.index'))->assertForbidden();
        $this->actingAs($employee->fresh())->get(route('admin.permissions.index'))->assertForbidden();
    }
}
