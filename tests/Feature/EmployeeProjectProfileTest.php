<?php

namespace Tests\Feature;

use App\Models\Permission;
use App\Models\Project;
use App\Models\ProjectRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EmployeeProjectProfileTest extends TestCase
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

    private function viewerWithPermissions(array $permissions): User
    {
        $viewer = User::factory()->create(['is_active' => true]);

        $viewer->directPermissions()->attach(
            Permission::query()->whereIn('name', $permissions)->pluck('id')->all()
        );

        return $viewer->fresh();
    }

    private function assign(Project $project, User $employee, string $roleName): void
    {
        $role = ProjectRole::resolveFor($project, $roleName);

        $project->members()->create([
            'project_role_id' => $role->getKey(),
            'user_id' => $employee->getKey(),
        ]);
    }

    public function test_employee_profiles_list_projects_types_roles_statuses_and_dates(): void
    {
        $employee = User::factory()->create(['name' => 'Nadia Rahman']);

        $project = Project::factory()->create([
            'name' => 'Apollo Portal',
            'status' => Project::STATUS_IN_PROGRESS,
            'start_date' => '2026-11-01',
            'expected_end_date' => '2026-12-15',
        ]);

        $categoryName = $project->category->name;

        $this->assign($project, $employee, 'Frontend Developer');
        $this->assign($project, $employee, 'UI/UX Designer');

        $this->actingAs($this->admin())
            ->get(route('admin.users.show', $employee))
            ->assertOk()
            ->assertSee('Projects')
            ->assertSee('Apollo Portal')
            ->assertSee($categoryName)
            ->assertSee('Frontend Developer')
            ->assertSee('UI/UX Designer')
            ->assertSee('In Progress')
            ->assertSee('Nov 1, 2026')
            ->assertSee('Dec 15, 2026')
            ->assertSee(route('projects.show', $project), false);
    }

    public function test_the_view_project_button_requires_access_to_that_project(): void
    {
        $employee = User::factory()->create();
        $project = Project::factory()->create(['name' => 'Restricted Project']);

        $this->assign($project, $employee, 'Backend Developer');

        $viewer = $this->viewerWithPermissions(['users.view']);

        $this->actingAs($viewer)
            ->get(route('admin.users.show', $employee))
            ->assertOk()
            ->assertSee('Restricted Project')
            ->assertSee('Backend Developer')
            ->assertDontSee(route('projects.show', $project), false);
    }

    public function test_a_viewer_who_belongs_to_the_project_gets_the_view_button(): void
    {
        $employee = User::factory()->create();
        $project = Project::factory()->create();

        $this->assign($project, $employee, 'Backend Developer');

        $viewer = $this->viewerWithPermissions(['users.view']);
        $this->assign($project, $viewer, 'Project Manager');

        $this->actingAs($viewer->fresh())
            ->get(route('admin.users.show', $employee))
            ->assertOk()
            ->assertSee(route('projects.show', $project), false);
    }

    public function test_employees_without_projects_see_an_empty_state(): void
    {
        $employee = User::factory()->create();

        $this->actingAs($this->admin())
            ->get(route('admin.users.show', $employee))
            ->assertOk()
            ->assertSee('This employee is not assigned to any project yet.');
    }
}
