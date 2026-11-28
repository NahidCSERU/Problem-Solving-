<?php

namespace Tests\Feature;

use App\Models\Permission;
use App\Models\Problem;
use App\Models\Project;
use App\Models\ProjectRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ProjectProblemsTest extends TestCase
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

    private function assign(Project $project, User $user, string $roleName): void
    {
        $role = ProjectRole::resolveFor($project, $roleName);

        $project->members()->create([
            'project_role_id' => $role->getKey(),
            'user_id' => $user->getKey(),
        ]);
    }

    /**
     * A tiny valid PNG image used for upload validation.
     */
    private function png(): string
    {
        return base64_decode(
            'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg=='
        );
    }

    /**
     * @return array<string, mixed>
     */
    private function problemPayload(Project $project): array
    {
        return [
            'title' => 'Login fails on the portal',
            'description' => '<p>The portal rejects valid credentials.</p>',
            'solution' => '<p>Fixed the session guard.</p>',
            'image' => UploadedFile::fake()->createWithContent('bug.png', $this->png()),
            'project_id' => $project->id,
        ];
    }

    public function test_project_members_can_submit_problems_under_their_project(): void
    {
        Storage::fake('public');

        $project = Project::factory()->create(['name' => 'Apollo Portal']);
        $member = $this->userWithPermissions(['problems.view', 'problems.create', 'problems.learn']);
        $this->assign($project, $member, 'Backend Developer');

        $this->actingAs($member)
            ->post(route('problems.store'), $this->problemPayload($project))
            ->assertRedirect(route('problems.index'));

        $problem = Problem::where('title', 'Login fails on the portal')->firstOrFail();

        $this->assertSame($project->id, $problem->project_id);
        $this->assertSame($member->id, $problem->user_id);
        $this->assertDatabaseHas('project_activities', [
            'project_id' => $project->id,
            'type' => 'problem_linked',
        ]);

        $this->actingAs($member)
            ->get(route('projects.show', $project))
            ->assertOk()
            ->assertSee('Login fails on the portal');

        $this->actingAs($member)
            ->get(route('problems.show', $problem))
            ->assertOk()
            ->assertSee('Apollo Portal');
    }

    public function test_a_problem_cannot_be_linked_to_a_project_the_employee_cannot_access(): void
    {
        Storage::fake('public');

        $project = Project::factory()->create();
        $outsider = $this->userWithPermissions(['problems.view', 'problems.create', 'problems.learn']);

        $this->actingAs($outsider)
            ->post(route('problems.store'), $this->problemPayload($project))
            ->assertForbidden();

        $this->assertDatabaseCount('problems', 0);
    }

    public function test_existing_problems_stay_available_without_a_project(): void
    {
        $problem = Problem::factory()->create(['title' => 'Printer offline']);
        $user = $this->userWithPermissions(['problems.view']);

        $this->actingAs($user)
            ->get(route('problems.index'))
            ->assertOk()
            ->assertSee('Printer offline');

        $this->actingAs($user)->get(route('problems.show', $problem))->assertOk();

        $this->assertNull($problem->fresh()->project_id);
    }

    public function test_problems_can_be_linked_to_a_project_through_the_edit_form(): void
    {
        Storage::fake('public');

        $project = Project::factory()->create();
        $problem = Problem::factory()->create();
        $admin = $this->admin();

        $this->actingAs($admin)
            ->get(route('problems.edit', $problem))
            ->assertOk()
            ->assertSee($project->name);

        $this->actingAs($admin)->put(route('problems.update', $problem), [
            'title' => $problem->title,
            'description' => $problem->description,
            'solution' => $problem->solution,
            'project_id' => $project->id,
        ])->assertRedirect(route('problems.index'));

        $this->assertSame($project->id, $problem->fresh()->project_id);
        $this->assertDatabaseHas('project_activities', [
            'project_id' => $project->id,
            'type' => 'problem_linked',
        ]);
    }
}
