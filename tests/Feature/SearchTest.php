<?php

namespace Tests\Feature;

use App\Models\Permission;
use App\Models\Problem;
use App\Models\Project;
use App\Models\ProjectRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SearchTest extends TestCase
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

    private function assign(Project $project, User $user): void
    {
        $project->members()->create([
            'project_role_id' => ProjectRole::resolveFor($project, 'Frontend Developer')->getKey(),
            'user_id' => $user->getKey(),
        ]);
    }

    public function test_search_matches_projects_and_problems_by_name_and_id(): void
    {
        $project = Project::factory()->create(['name' => 'Apollo Portal']);
        Problem::factory()->create(['title' => 'Apollo login loop']);
        Project::factory()->create(['name' => 'Billing Service']);
        Problem::factory()->create(['title' => 'Invoice rounding']);

        $this->actingAs($this->admin())
            ->get(route('search.index', ['search' => 'Apollo']))
            ->assertOk()
            ->assertSee('Apollo Portal')
            ->assertSee('Apollo login loop')
            ->assertDontSee('Billing Service')
            ->assertDontSee('Invoice rounding');

        $this->actingAs($this->admin())
            ->get(route('search.index', ['search' => (string) $project->id]))
            ->assertOk()
            ->assertSee('Apollo Portal');
    }

    public function test_project_members_only_find_projects_they_belong_to(): void
    {
        $user = $this->userWithPermissions(['problems.view']);

        $own = Project::factory()->create(['name' => 'Delivery Hub']);
        Project::factory()->create(['name' => 'Hidden Roadmap']);

        $this->assign($own, $user);

        $this->actingAs($user)
            ->get(route('search.index', ['search' => 'Delivery']))
            ->assertOk()
            ->assertSee('Delivery Hub');

        $this->actingAs($user)
            ->get(route('search.index', ['search' => 'Hidden']))
            ->assertOk()
            ->assertDontSee('Hidden Roadmap')
            ->assertSee('No projects match');
    }

    public function test_employees_without_the_problem_permission_do_not_see_problems(): void
    {
        $user = $this->userWithPermissions([]);

        $project = Project::factory()->create(['name' => 'Ops Console']);
        Problem::factory()->create(['title' => 'Ops console crash']);

        $this->assign($project, $user);

        $this->actingAs($user)
            ->get(route('search.index', ['search' => 'Ops']))
            ->assertOk()
            ->assertSee('Ops Console')
            ->assertDontSee('Ops console crash');
    }

    public function test_the_search_page_is_reachable_from_the_navigation(): void
    {
        $this->actingAs($this->admin())
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('action="'.route('search.index').'"', false)
            ->assertSee('Search projects &amp; problems', false);
    }

    public function test_an_empty_search_asks_for_a_name_or_id(): void
    {
        $this->actingAs($this->admin())
            ->get(route('search.index'))
            ->assertOk()
            ->assertSee('Enter a name or an ID to search across projects and problems.');
    }
}
