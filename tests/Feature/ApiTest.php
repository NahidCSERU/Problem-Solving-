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
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ApiTest extends TestCase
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

    private function employee(array $permissions): User
    {
        $user = User::factory()->create(['is_active' => true]);

        $user->directPermissions()->attach(
            Permission::query()->whereIn('name', $permissions)->pluck('id')->all()
        );

        return $user->fresh();
    }

    public function test_employees_can_request_a_token_and_read_their_profile(): void
    {
        $user = $this->employee(['problems.view']);
        $user->forceFill(['password' => bcrypt('secret-password')])->save();

        $response = $this->postJson('/api/login', [
            'email' => $user->email,
            'password' => 'secret-password',
            'device_name' => 'phpunit',
        ])->assertOk()
            ->assertJsonStructure(['token', 'token_type', 'user' => ['id', 'name', 'email']]);

        $token = $response->json('token');

        $this->withHeader('Authorization', 'Bearer '.$token)
            ->getJson('/api/me')
            ->assertOk()
            ->assertJsonPath('data.email', $user->email);

        $this->assertDatabaseHas('personal_access_tokens', ['tokenable_id' => $user->id]);
    }

    public function test_invalid_credentials_and_inactive_accounts_are_rejected(): void
    {
        $user = $this->employee(['problems.view']);

        $this->postJson('/api/login', [
            'email' => $user->email,
            'password' => 'wrong-password',
        ])->assertStatus(422);

        $inactive = User::factory()->create([
            'is_active' => false,
            'password' => bcrypt('secret-password'),
        ]);

        $this->postJson('/api/login', [
            'email' => $inactive->email,
            'password' => 'secret-password',
        ])->assertStatus(422);
    }

    public function test_api_requires_authentication(): void
    {
        $this->getJson('/api/problems')->assertUnauthorized();
        $this->getJson('/api/projects')->assertUnauthorized();
        $this->getJson('/api/dashboard')->assertUnauthorized();
    }

    public function test_problems_can_be_listed_searched_and_created(): void
    {
        Storage::fake('public');

        Sanctum::actingAs($this->admin());

        $existing = Problem::factory()->create(['title' => 'Apollo login loop']);
        $project = Project::factory()->create();

        $this->getJson('/api/problems?search=Apollo')
            ->assertOk()
            ->assertJsonFragment(['title' => 'Apollo login loop']);

        $this->getJson('/api/problems/'.$existing->id)
            ->assertOk()
            ->assertJsonPath('data.title', 'Apollo login loop');

        $this->post('/api/problems', [
            'title' => 'Checkout fails',
            'description' => '<p>Checkout returns a 500 error.</p>',
            'solution' => '<p>Rebuild the payment intent.</p>',
            'project_id' => $project->id,
            'image' => UploadedFile::fake()->image('cover.png', 640, 480),
            'description_media' => [UploadedFile::fake()->image('before.png', 640, 480)],
        ], ['Accept' => 'application/json'])->assertCreated();

        $problem = Problem::where('title', 'Checkout fails')->firstOrFail();

        $this->assertSame($project->id, $problem->project_id);
        $this->assertSame(1, $problem->attachments()->count());

        $url = $this->getJson('/api/problems/'.$problem->id)
            ->assertOk()
            ->json('data.attachments.0.url');

        // Attachment links must render outside the API session (browser <img>, mobile app).
        $this->get($url)->assertOk();
        $this->get(preg_replace('/signature=[^&]+/', 'signature=invalid', $url))->assertForbidden();
        $this->assertDatabaseHas('project_activities', [
            'project_id' => $project->id,
            'type' => 'problem_linked',
        ]);
    }

    public function test_media_can_be_added_to_an_existing_problem_over_multipart_post(): void
    {
        Storage::fake('public');

        Sanctum::actingAs($this->admin());

        $problem = Problem::factory()->create();

        $this->post('/api/problems/'.$problem->id, [
            'title' => $problem->title,
            'description' => '<p>Updated description.</p>',
            'solution' => '<p>Updated solution.</p>',
            'solution_media' => [UploadedFile::fake()->image('after.png', 640, 480)],
        ], ['Accept' => 'application/json'])->assertOk();

        $this->assertSame(1, $problem->fresh()->attachments()->count());

        $url = $this->getJson('/api/problems/'.$problem->id)
            ->assertOk()
            ->json('data.attachments.0.url');

        $this->get($url)->assertOk();
    }

    public function test_problem_write_endpoints_enforce_permissions(): void
    {
        Sanctum::actingAs($this->employee(['problems.view']));

        $problem = Problem::factory()->create();

        $this->postJson('/api/problems', [])->assertForbidden();
        $this->deleteJson('/api/problems/'.$problem->id)->assertForbidden();
        $this->getJson('/api/problems')->assertOk();
    }

    public function test_project_visibility_and_team_updates(): void
    {
        Storage::fake('public');

        $manager = $this->employee(['projects.view', 'projects.members', 'projects.edit']);
        $employee = $this->employee([]);

        $project = Project::factory()->create(['name' => 'Apollo Portal']);
        Project::factory()->create(['name' => 'Hidden Roadmap']);

        Sanctum::actingAs($manager);

        $this->getJson('/api/projects')
            ->assertOk()
            ->assertJsonFragment(['name' => 'Apollo Portal'])
            ->assertJsonFragment(['name' => 'Hidden Roadmap']);

        $this->postJson("/api/projects/{$project->id}/members", [
            'user_id' => $employee->id,
            'role_name' => 'Frontend Developer',
        ])->assertCreated()->assertJsonPath('data.name', $employee->name);

        $member = $project->members()->firstOrFail();

        $this->getJson("/api/projects/{$project->id}")
            ->assertOk()
            ->assertJsonPath('data.name', 'Apollo Portal')
            ->assertJsonCount(1, 'data.members');

        $this->getJson("/api/projects/{$project->id}/problems")
            ->assertOk();

        $this->deleteJson("/api/projects/{$project->id}/members/{$member->id}")->assertNoContent();
        $this->assertDatabaseMissing('project_members', ['id' => $member->id]);

        Sanctum::actingAs($this->employee([]));
        $this->getJson("/api/projects/{$project->id}")->assertForbidden();
    }

    public function test_dashboard_and_search_are_permission_aware(): void
    {
        Project::factory()->create(['name' => 'Apollo Portal']);
        Problem::factory()->create(['title' => 'Apollo login loop']);

        Sanctum::actingAs($this->admin());

        $this->getJson('/api/dashboard')
            ->assertOk()
            ->assertJsonStructure(['data' => ['projects' => ['total'], 'learning' => ['learned']]]);

        $this->getJson('/api/search?search=Apollo')
            ->assertOk()
            ->assertJsonPath('data.totals.projects', 1)
            ->assertJsonPath('data.totals.problems', 1);

        Sanctum::actingAs($this->employee([]));

        $this->getJson('/api/dashboard')
            ->assertOk()
            ->assertJsonPath('data.learning', null)
            ->assertJsonPath('data.projects', null);

        $this->getJson('/api/search?search=Apollo')
            ->assertOk()
            ->assertJsonPath('data.totals.projects', 0)
            ->assertJsonPath('data.totals.problems', 0);
    }

    public function test_members_only_see_their_own_projects(): void
    {
        $member = $this->employee([]);
        $own = Project::factory()->create(['name' => 'Assigned Project']);
        Project::factory()->create(['name' => 'Unrelated Project']);

        $own->members()->create([
            'project_role_id' => ProjectRole::resolveFor($own, 'Frontend Developer')->getKey(),
            'user_id' => $member->id,
        ]);

        Sanctum::actingAs($member);

        $this->getJson('/api/projects')
            ->assertOk()
            ->assertJsonFragment(['name' => 'Assigned Project'])
            ->assertJsonMissing(['name' => 'Unrelated Project']);
    }

    public function test_logout_revokes_the_token(): void
    {
        $user = $this->employee(['problems.view']);
        $token = $user->createToken('test')->plainTextToken;

        $this->withHeader('Authorization', 'Bearer '.$token)
            ->postJson('/api/logout')
            ->assertOk();

        $this->assertDatabaseCount('personal_access_tokens', 0);
    }
}
