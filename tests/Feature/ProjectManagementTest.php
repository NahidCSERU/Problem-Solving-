<?php

namespace Tests\Feature;

use App\Models\Permission;
use App\Models\Problem;
use App\Models\Project;
use App\Models\ProjectAttachment;
use App\Models\ProjectCategory;
use App\Models\ProjectMember;
use App\Models\ProjectRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ProjectManagementTest extends TestCase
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

    private function assign(Project $project, User $user, string $roleName = 'Frontend Developer'): ProjectMember
    {
        $role = ProjectRole::resolveFor($project, $roleName);

        return $project->members()->create([
            'project_role_id' => $role->getKey(),
            'user_id' => $user->getKey(),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(ProjectCategory $category, array $overrides = []): array
    {
        return array_merge([
            'name' => 'Apollo Portal',
            'project_category_id' => $category->getKey(),
            'description' => '<p>Build the employee portal.</p>',
            'status' => Project::STATUS_PENDING,
            'start_date' => '2026-11-01',
            'expected_end_date' => '2026-12-01',
        ], $overrides);
    }

    public function test_the_project_dashboard_shows_status_totals(): void
    {
        Project::factory()->create(['status' => Project::STATUS_PENDING]);
        Project::factory()->create(['status' => Project::STATUS_IN_PROGRESS]);
        Project::factory()->create(['status' => Project::STATUS_COMPLETED]);
        Project::factory()->create(['status' => Project::STATUS_ON_HOLD]);

        $response = $this->actingAs($this->admin())->get(route('projects.index'));

        $response->assertOk()
            ->assertSee('Total projects')
            ->assertSee('In progress')
            ->assertSee('On hold')
            ->assertViewHas('stats', fn (array $stats) => $stats === [
                'total' => 4,
                'pending' => 1,
                'in_progress' => 1,
                'completed' => 1,
                'on_hold' => 1,
            ]);
    }

    public function test_administrators_can_create_a_project_with_team_and_attachments(): void
    {
        Storage::fake('public');

        $category = ProjectCategory::factory()->create();
        $employee = User::factory()->create(['is_active' => true, 'name' => 'Nadia Rahman']);
        $admin = $this->admin();

        $this->actingAs($admin)->post(route('projects.store'), $this->payload($category, [
            'members' => [
                ['user_id' => $employee->id, 'role_name' => 'Frontend Developer'],
            ],
            'attachments' => [
                UploadedFile::fake()->create('plan.pdf', 120, 'application/pdf'),
            ],
        ]))->assertRedirect();

        $project = Project::firstOrFail();

        $this->assertSame('Apollo Portal', $project->name);
        $this->assertSame($admin->id, $project->created_by);
        $this->assertSame($category->id, $project->project_category_id);
        $this->assertSame(5, $project->roles()->count(), 'A new project starts with the standard responsibilities.');

        $member = $project->members()->with('role')->firstOrFail();
        $this->assertSame($employee->id, $member->user_id);
        $this->assertSame('Frontend Developer', $member->role->name);

        $attachment = ProjectAttachment::firstOrFail();
        $this->assertSame('plan.pdf', $attachment->original_name);
        Storage::disk('public')->assertExists($attachment->path);

        $this->assertDatabaseHas('project_activities', [
            'project_id' => $project->id,
            'type' => 'created',
        ]);
        $this->assertDatabaseHas('project_activities', [
            'project_id' => $project->id,
            'type' => 'attachment_uploaded',
        ]);
    }

    public function test_a_project_can_be_created_without_any_members(): void
    {
        $category = ProjectCategory::factory()->create();

        $this->actingAs($this->admin())
            ->post(route('projects.store'), $this->payload($category))
            ->assertRedirect();

        $project = Project::firstOrFail();

        $this->assertSame(0, $project->members()->count());
        $this->assertSame(0, $project->attachments()->count());
    }

    public function test_inactive_categories_cannot_be_chosen_for_a_new_project(): void
    {
        $category = ProjectCategory::factory()->inactive()->create();

        $this->actingAs($this->admin())
            ->post(route('projects.store'), $this->payload($category))
            ->assertSessionHasErrors('project_category_id');

        $this->assertDatabaseCount('projects', 0);
    }

    public function test_employees_only_see_and_open_projects_they_belong_to(): void
    {
        $member = $this->userWithPermissions(['problems.view']);
        $outsider = $this->userWithPermissions(['problems.view']);

        $assigned = Project::factory()->create(['name' => 'Assigned Project']);
        $other = Project::factory()->create(['name' => 'Unrelated Project']);

        $this->assign($assigned, $member);

        $this->actingAs($member)
            ->get(route('projects.index'))
            ->assertOk()
            ->assertSee('Assigned Project')
            ->assertDontSee('Unrelated Project');

        $this->actingAs($member)->get(route('projects.show', $assigned))->assertOk();
        $this->actingAs($outsider)->get(route('projects.show', $other))->assertForbidden();
    }

    public function test_the_global_view_permission_grants_access_to_every_project(): void
    {
        $project = Project::factory()->create();
        $viewer = $this->userWithPermissions(['projects.view']);

        $this->actingAs($viewer)->get(route('projects.show', $project))->assertOk();
        $this->actingAs($viewer)->get(route('projects.index'))->assertOk()->assertSee($project->name);
    }

    public function test_project_updates_record_status_and_detail_changes(): void
    {
        $project = Project::factory()->create([
            'status' => Project::STATUS_PENDING,
            'name' => 'Old name',
        ]);

        $this->actingAs($this->admin())->put(route('projects.update', $project), [
            'name' => 'New name',
            'project_category_id' => $project->project_category_id,
            'description' => '<p>Updated scope.</p>',
            'status' => Project::STATUS_IN_PROGRESS,
            'start_date' => '2026-11-01',
            'expected_end_date' => '2026-12-15',
        ])->assertRedirect(route('projects.show', $project));

        $project->refresh();

        $this->assertSame('New name', $project->name);
        $this->assertSame(Project::STATUS_IN_PROGRESS, $project->status);

        $statusActivity = $project->activities()->where('type', 'status_changed')->firstOrFail();
        $this->assertSame('Pending', $statusActivity->changes['status']['from']);
        $this->assertSame('In Progress', $statusActivity->changes['status']['to']);
        $this->assertSame($this->admin()->id, $statusActivity->user_id);

        $this->assertDatabaseHas('project_activities', [
            'project_id' => $project->id,
            'type' => 'updated',
        ]);
    }

    public function test_deleting_a_project_removes_its_files_but_keeps_its_problems(): void
    {
        Storage::fake('public');

        $project = Project::factory()->create();

        Storage::disk('public')->put('projects/'.$project->id.'/spec.pdf', 'file');

        $attachment = $project->attachments()->create([
            'path' => 'projects/'.$project->id.'/spec.pdf',
            'original_name' => 'spec.pdf',
            'mime_type' => 'application/pdf',
            'size' => 4,
            'uploaded_by' => $this->admin()->id,
        ]);

        $problem = Problem::factory()->create(['project_id' => $project->id]);

        $this->actingAs($this->admin())
            ->delete(route('projects.destroy', $project))
            ->assertRedirect(route('projects.index'));

        $this->assertModelMissing($project);
        $this->assertModelMissing($attachment);
        Storage::disk('public')->assertMissing($attachment->path);
        $this->assertDatabaseHas('problems', ['id' => $problem->id, 'project_id' => null]);
    }

    public function test_the_project_create_edit_and_show_screens_render(): void
    {
        $project = Project::factory()->create(['name' => 'Render Me']);
        $admin = $this->admin();

        $this->actingAs($admin)->get(route('projects.create'))->assertOk()->assertSee('Create a project');
        $this->actingAs($admin)->get(route('projects.edit', $project))->assertOk()->assertSee('Edit project');
        $this->actingAs($admin)->get(route('projects.show', $project))
            ->assertOk()
            ->assertSee('Render Me')
            ->assertSee('Activity history');
    }

    public function test_employees_without_the_create_permission_cannot_create_projects(): void
    {
        $employee = $this->userWithPermissions(['problems.view']);

        $this->actingAs($employee)->get(route('projects.create'))->assertForbidden();
        $this->actingAs($employee)->post(route('projects.store'), [])->assertForbidden();
    }

    public function test_project_videos_can_be_uploaded_and_played_inline(): void
    {
        Storage::fake('public');

        $category = ProjectCategory::factory()->create();

        $this->actingAs($this->admin())->post(route('projects.store'), $this->payload($category, [
            'attachments' => [
                UploadedFile::fake()->create('demo.mp4', 4096, 'video/mp4'),
            ],
        ]))->assertRedirect();

        $project = Project::firstOrFail();
        $attachment = $project->attachments()->firstOrFail();

        $this->assertTrue($attachment->isVideo());
        $this->assertSame('bi-file-earmark-play', $attachment->icon());

        $this->actingAs($this->admin())
            ->get(route('projects.attachments.stream', [$project, $attachment]))
            ->assertOk()
            ->assertHeader('content-type', 'video/mp4');

        $this->actingAs($this->admin())
            ->get(route('projects.show', $project))
            ->assertOk()
            ->assertSee('media-video', false)
            ->assertSee($attachment->streamUrl(), false);
    }
}
