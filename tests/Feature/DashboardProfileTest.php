<?php

namespace Tests\Feature;

use App\Models\Permission;
use App\Models\Problem;
use App\Models\Project;
use App\Models\ProjectRole;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardProfileTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
    }

    private function employee(): User
    {
        $user = User::factory()->create();
        $user->roles()->attach(Role::where('name', 'employee')->firstOrFail());

        return $user->fresh();
    }

    private function userWithPermissions(array $permissions): User
    {
        $user = User::factory()->create(['is_active' => true]);

        $user->directPermissions()->attach(
            Permission::query()->whereIn('name', $permissions)->pluck('id')->all()
        );

        return $user->fresh();
    }

    private function assign(Project $project, User $employee, string $roleName = 'Frontend Developer'): void
    {
        $role = ProjectRole::resolveFor($project, $roleName);

        $project->members()->create([
            'project_role_id' => $role->getKey(),
            'user_id' => $employee->getKey(),
        ]);
    }

    public function test_employees_without_problem_permissions_get_a_project_dashboard(): void
    {
        $project = Project::factory()->create([
            'name' => 'Apollo Portal',
            'status' => Project::STATUS_IN_PROGRESS,
        ]);

        $user = User::factory()->create(['is_active' => true]);
        $this->assign($project, $user);

        $this->actingAs($user->fresh())
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Project overview')
            ->assertSee('Recent projects')
            ->assertSee('Apollo Portal')
            ->assertSee('In Progress')
            ->assertSee('Show all projects')
            ->assertDontSee('Learning overview')
            ->assertDontSee('Recent problems')
            ->assertDontSee('Show all problems');
    }

    public function test_employees_with_only_problem_permissions_get_the_problem_dashboard(): void
    {
        $user = $this->employee();
        $problem = Problem::factory()->create(['title' => 'Printer is offline']);

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Learning overview')
            ->assertSee('Recent problems')
            ->assertSee('Printer is offline')
            ->assertSee('Show all problems')
            ->assertDontSee('Project overview')
            ->assertDontSee('Show all projects');
    }

    public function test_employees_with_both_modules_get_a_combined_dashboard(): void
    {
        $user = $this->userWithPermissions(['problems.view', 'projects.view']);

        $problem = Problem::factory()->create(['title' => 'Payment gateway timeout']);
        $project = Project::factory()->create(['name' => 'Apollo Portal']);

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Project overview')
            ->assertSee('Learning overview')
            ->assertSee($project->name)
            ->assertSee($problem->title)
            ->assertSee('Show all projects')
            ->assertSee('Show all problems')
            ->assertSee(route('projects.index'), false)
            ->assertSee(route('problems.index'), false);
    }

    public function test_the_dashboard_shows_personal_progress(): void
    {
        $user = $this->employee();
        $problems = Problem::factory()->count(2)->create();
        $user->learnedProblems()->attach($problems->pluck('id'), ['learned_at' => now()]);

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Welcome back')
            ->assertSee('100%');
    }

    public function test_administrators_see_the_employee_snapshot_on_the_dashboard(): void
    {
        $admin = User::where('email', config('psms.admin.email'))->firstOrFail();

        $this->actingAs($admin)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Active employees')
            ->assertSee('Top learners');
    }

    public function test_employees_can_view_and_update_their_own_profile(): void
    {
        $user = $this->employee();

        $this->actingAs($user)->get(route('profile.show'))->assertOk();
        $this->actingAs($user)->get(route('profile.edit'))->assertOk();

        $this->actingAs($user)->put(route('profile.update'), [
            'name' => 'Updated Name',
            'email' => $user->email,
            'phone' => '01800000000',
            'bio' => 'Support engineer',
        ])->assertRedirect(route('profile.show'));

        $user->refresh();

        $this->assertSame('Updated Name', $user->name);
        $this->assertSame('01800000000', $user->phone);
    }

    public function test_changing_the_password_requires_the_current_password(): void
    {
        $user = $this->employee();

        $this->actingAs($user)->put(route('profile.update'), [
            'name' => $user->name,
            'email' => $user->email,
            'password' => 'brand-new-password',
            'password_confirmation' => 'brand-new-password',
            'current_password' => 'not-the-right-one',
        ])->assertSessionHasErrors('current_password');

        $this->actingAs($user)->put(route('profile.update'), [
            'name' => $user->name,
            'email' => $user->email,
            'password' => 'brand-new-password',
            'password_confirmation' => 'brand-new-password',
            'current_password' => 'password',
        ])->assertRedirect(route('profile.show'));
    }

    public function test_employees_only_see_their_own_profile_page(): void
    {
        $user = $this->employee();
        $other = User::factory()->create(['name' => 'Someone Else']);

        $this->actingAs($user)
            ->get(route('profile.show'))
            ->assertOk()
            ->assertDontSee('Someone Else');
    }
}
