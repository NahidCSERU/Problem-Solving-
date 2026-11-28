<?php

namespace Tests\Feature;

use App\Models\Permission;
use App\Models\Problem;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminEmployeeManagementTest extends TestCase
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

    public function test_employees_cannot_open_the_employee_list(): void
    {
        $employee = User::factory()->create();
        $employee->roles()->attach(Role::where('name', 'employee')->firstOrFail());

        $this->actingAs($employee->fresh())->get(route('admin.users.index'))->assertForbidden();
    }

    public function test_administrators_can_see_the_employee_list(): void
    {
        User::factory()->count(3)->create();

        $this->actingAs($this->admin())
            ->get(route('admin.users.index'))
            ->assertOk()
            ->assertSee('Employees');
    }

    public function test_the_employee_create_and_edit_screens_are_reachable(): void
    {
        $employee = User::factory()->create();
        $admin = $this->admin();

        // "create" must not be swallowed by the numeric {user} route.
        $this->actingAs($admin)->get(route('admin.users.create'))->assertOk()->assertSee('Add an employee');
        $this->actingAs($admin)->get(route('admin.users.edit', $employee))->assertOk()->assertSee('Edit '.$employee->name);
        $this->actingAs($admin)->get(route('admin.users.show', $employee))->assertOk();
    }

    public function test_administrators_can_create_an_employee_with_roles_and_permissions(): void
    {
        $employeeRole = Role::where('name', 'employee')->firstOrFail();
        $deletePermission = Permission::where('name', 'problems.delete')->firstOrFail();

        $this->actingAs($this->admin())->post(route('admin.users.store'), [
            'name' => 'Rumana Akter',
            'email' => 'rumana@psms.local',
            'employee_code' => 'EMP-0100',
            'designation' => 'Support Engineer',
            'department' => 'Operations',
            'phone' => '01700000000',
            'password' => 'secret-password',
            'password_confirmation' => 'secret-password',
            'is_active' => '1',
            'roles' => [$employeeRole->id],
            'permissions' => [$deletePermission->id],
        ])->assertRedirect();

        $employee = User::where('email', 'rumana@psms.local')->firstOrFail();

        $this->assertTrue($employee->roles->contains($employeeRole));
        $this->assertTrue($employee->hasPermission('problems.delete'));
        $this->assertTrue($employee->hasPermission('problems.view'));
        $this->assertTrue($employee->is_active);
    }

    public function test_employee_profiles_show_learning_progress(): void
    {
        $employee = User::factory()->create(['name' => 'Jamal Uddin']);
        $problems = Problem::factory()->count(2)->create();
        $employee->learnedProblems()->attach($problems->pluck('id'), ['learned_at' => now()]);

        $this->actingAs($this->admin())
            ->get(route('admin.users.show', $employee))
            ->assertOk()
            ->assertSee('Jamal Uddin')
            ->assertSee($problems[0]->title)
            ->assertSee('100%');
    }

    public function test_administrators_cannot_deactivate_themselves(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->put(route('admin.users.update', $admin), [
            'name' => $admin->name,
            'email' => $admin->email,
        ])->assertSessionHasErrors('is_active');

        $this->assertTrue($admin->fresh()->is_active);
    }

    public function test_administrators_cannot_delete_themselves(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)
            ->delete(route('admin.users.destroy', $admin))
            ->assertSessionHas('error');

        $this->assertModelExists($admin);
    }

    public function test_deleting_an_employee_keeps_their_problems_without_an_author(): void
    {
        $employee = User::factory()->create();
        $problem = Problem::factory()->create(['user_id' => $employee->id]);

        $this->actingAs($this->admin())
            ->delete(route('admin.users.destroy', $employee))
            ->assertRedirect(route('admin.users.index'));

        $this->assertModelMissing($employee);
        $this->assertNull($problem->fresh()->user_id);
    }
}
