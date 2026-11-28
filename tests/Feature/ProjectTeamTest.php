<?php

namespace Tests\Feature;

use App\Models\Permission;
use App\Models\Project;
use App\Models\ProjectMember;
use App\Models\ProjectRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProjectTeamTest extends TestCase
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

    private function userWithPermissions(array $permissions): User
    {
        $user = User::factory()->create(['is_active' => true]);

        $user->directPermissions()->attach(
            Permission::query()->whereIn('name', $permissions)->pluck('id')->all()
        );

        return $user->fresh();
    }

    private function assign(Project $project, User $user, string $roleName): ProjectMember
    {
        $role = ProjectRole::resolveFor($project, $roleName);

        return $project->members()->create([
            'project_role_id' => $role->getKey(),
            'user_id' => $user->getKey(),
        ]);
    }

    public function test_authorized_members_can_create_roles_and_assign_employees(): void
    {
        $project = Project::factory()->create();
        $manager = $this->userWithPermissions(['projects.members', 'problems.view']);
        $this->assign($project, $manager, 'Project Manager');

        $employee = User::factory()->create(['is_active' => true, 'name' => 'Sadia Islam']);

        $this->actingAs($manager->fresh())
            ->post(route('projects.roles.store', $project), ['name' => 'QA Engineer'])
            ->assertRedirect();

        $role = $project->roles()->where('name', 'QA Engineer')->firstOrFail();
        $this->assertDatabaseHas('project_activities', [
            'project_id' => $project->id,
            'type' => 'role_created',
        ]);

        // Project roles stay separate from the global authentication roles.
        $this->assertDatabaseMissing('roles', ['name' => 'QA Engineer']);

        $this->actingAs($manager->fresh())
            ->post(route('projects.members.store', $project), [
                'user_id' => $employee->id,
                'project_role_id' => $role->id,
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('project_members', [
            'project_id' => $project->id,
            'project_role_id' => $role->id,
            'user_id' => $employee->id,
        ]);
        $this->assertDatabaseHas('project_activities', [
            'project_id' => $project->id,
            'type' => 'member_added',
        ]);
    }

    public function test_the_same_responsibility_cannot_be_assigned_twice(): void
    {
        $project = Project::factory()->create();
        $employee = User::factory()->create(['is_active' => true]);
        $role = ProjectRole::resolveFor($project, 'Backend Developer');

        $this->assign($project, $employee, 'Backend Developer');

        $this->actingAs($this->admin())
            ->post(route('projects.members.store', $project), [
                'user_id' => $employee->id,
                'project_role_id' => $role->id,
            ])
            ->assertSessionHas('error');

        $this->assertSame(1, $project->members()->count());
    }

    public function test_a_members_responsibility_can_be_updated_and_removed(): void
    {
        $project = Project::factory()->create();
        $employee = User::factory()->create(['is_active' => true]);
        $member = $this->assign($project, $employee, 'Frontend Developer');
        $newRole = ProjectRole::resolveFor($project, 'Backend Developer');

        $this->actingAs($this->admin())
            ->put(route('projects.members.update', [$project, $member]), [
                'project_role_id' => $newRole->id,
            ])
            ->assertRedirect();

        $this->assertSame($newRole->id, $member->fresh()->project_role_id);
        $this->assertDatabaseHas('project_activities', [
            'project_id' => $project->id,
            'type' => 'member_role_updated',
        ]);

        $this->actingAs($this->admin())
            ->delete(route('projects.members.destroy', [$project, $member]))
            ->assertRedirect();

        $this->assertModelMissing($member);
        $this->assertDatabaseHas('project_activities', [
            'project_id' => $project->id,
            'type' => 'member_removed',
        ]);
    }

    public function test_a_role_that_is_still_held_cannot_be_deleted(): void
    {
        $project = Project::factory()->create();
        $employee = User::factory()->create(['is_active' => true]);
        $this->assign($project, $employee, 'Mobile App Developer');

        $role = $project->roles()->where('name', 'Mobile App Developer')->firstOrFail();

        $this->actingAs($this->admin())
            ->delete(route('projects.roles.destroy', [$project, $role]))
            ->assertSessionHas('error');

        $this->assertModelExists($role);
    }

    public function test_an_unused_project_role_can_be_renamed_and_deleted(): void
    {
        $project = Project::factory()->create();
        $role = ProjectRole::resolveFor($project, 'Temporary Role');

        $this->actingAs($this->admin())
            ->put(route('projects.roles.update', [$project, $role]), ['name' => 'Renamed Role'])
            ->assertRedirect();

        $this->assertSame('Renamed Role', $role->fresh()->name);

        $this->actingAs($this->admin())
            ->delete(route('projects.roles.destroy', [$project, $role->fresh()]))
            ->assertRedirect();

        $this->assertModelMissing($role);
        $this->assertDatabaseHas('project_activities', [
            'project_id' => $project->id,
            'type' => 'role_deleted',
        ]);
    }

    public function test_role_names_are_unique_per_project(): void
    {
        $project = Project::factory()->create();
        ProjectRole::resolveFor($project, 'Data Engineer');

        $this->actingAs($this->admin())
            ->post(route('projects.roles.store', $project), ['name' => 'Data Engineer'])
            ->assertSessionHasErrors('name');

        $this->assertSame(1, $project->roles()->where('name', 'Data Engineer')->count());
    }

    public function test_employees_without_the_member_permission_cannot_assign_anybody(): void
    {
        $project = Project::factory()->create();
        $user = $this->userWithPermissions(['problems.view']);
        $this->assign($project, $user, 'Frontend Developer');
        $employee = User::factory()->create(['is_active' => true]);
        $role = ProjectRole::resolveFor($project, 'Backend Developer');

        $this->actingAs($user->fresh())
            ->post(route('projects.members.store', $project), [
                'user_id' => $employee->id,
                'project_role_id' => $role->id,
            ])
            ->assertForbidden();
    }

    public function test_members_with_the_permission_cannot_manage_other_projects(): void
    {
        $own = Project::factory()->create();
        $other = Project::factory()->create();

        $manager = $this->userWithPermissions(['projects.members']);
        $this->assign($own, $manager, 'Project Manager');

        $employee = User::factory()->create(['is_active' => true]);
        $role = ProjectRole::resolveFor($other, 'Frontend Developer');

        $this->actingAs($manager->fresh())
            ->post(route('projects.members.store', $other), [
                'user_id' => $employee->id,
                'project_role_id' => $role->id,
            ])
            ->assertForbidden();
    }
}
