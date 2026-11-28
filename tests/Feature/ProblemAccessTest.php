<?php

namespace Tests\Feature;

use App\Models\Permission;
use App\Models\Problem;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ProblemAccessTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
    }

    private function employeeWithPermissions(array $permissions): User
    {
        $user = User::factory()->create();

        $ids = Permission::query()->whereIn('name', $permissions)->pluck('id')->all();
        $user->directPermissions()->attach($ids);

        return $user->fresh();
    }

    public function test_employees_with_the_view_permission_can_browse_problems(): void
    {
        Problem::factory()->count(3)->create();

        $this->actingAs($this->employeeWithPermissions(['problems.view']))
            ->get(route('problems.index'))
            ->assertOk()
            ->assertSee('Problems &amp; Solutions', false);
    }

    public function test_employees_without_the_view_permission_are_forbidden(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('problems.index'))
            ->assertForbidden();
    }

    public function test_employees_with_the_create_permission_can_submit_a_problem(): void
    {
        Storage::fake('public');

        $user = $this->employeeWithPermissions(['problems.view', 'problems.create', 'problems.learn']);

        $this->actingAs($user)->post(route('problems.store'), [
            'title' => 'Printer is offline',
            'description' => '<p>The office printer lost its connection.</p>',
            'solution' => '<p>Restarted the print spooler.</p>',
            'image' => UploadedFile::fake()->createWithContent('problem.png', $this->png()),
        ])->assertRedirect(route('problems.index'));

        $problem = Problem::firstOrFail();

        $this->assertSame('Printer is offline', $problem->title);
        $this->assertSame($user->id, $problem->user_id);
        Storage::disk('public')->assertExists($problem->image_path);
    }

    public function test_employees_without_the_create_permission_cannot_submit(): void
    {
        $this->actingAs($this->employeeWithPermissions(['problems.view']))
            ->get(route('problems.create'))
            ->assertForbidden();
    }

    public function test_edit_and_delete_require_their_permissions(): void
    {
        $problem = Problem::factory()->create();
        $user = $this->employeeWithPermissions(['problems.view']);

        $this->actingAs($user)->get(route('problems.edit', $problem))->assertForbidden();
        $this->actingAs($user)->delete(route('problems.destroy', $problem))->assertForbidden();

        $editor = $this->employeeWithPermissions(['problems.view', 'problems.edit']);
        $this->actingAs($editor)->get(route('problems.edit', $problem))->assertOk();

        $this->actingAs($editor)->delete(route('problems.destroy', $problem))->assertForbidden();

        $deleter = $this->employeeWithPermissions(['problems.view', 'problems.delete']);
        $this->actingAs($deleter)->delete(route('problems.destroy', $problem))->assertRedirect(route('problems.index'));
        $this->assertModelMissing($problem);
    }

    public function test_the_employee_role_can_use_the_problem_module(): void
    {
        $employee = User::factory()->create();
        $employee->roles()->attach(Role::where('name', 'employee')->firstOrFail());

        $this->actingAs($employee->fresh())->get(route('problems.index'))->assertOk();
        $this->assertTrue($employee->fresh()->hasPermission('problems.create'));
        $this->assertFalse($employee->fresh()->hasPermission('problems.delete'));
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
}
