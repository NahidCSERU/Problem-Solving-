<?php

namespace Tests\Feature;

use App\Models\Project;
use App\Models\ProjectCategory;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProjectCategoryTest extends TestCase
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

    public function test_administrators_can_create_update_and_delete_categories(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->get(route('admin.project-categories.index'))
            ->assertOk()
            ->assertSee('Project categories');

        $this->actingAs($admin)->post(route('admin.project-categories.store'), [
            'name' => 'Design System',
            'description' => 'Shared UI components.',
            'is_active' => '0',
        ])->assertRedirect(route('admin.project-categories.index'));

        $category = ProjectCategory::where('name', 'Design System')->firstOrFail();
        $this->assertFalse($category->is_active);

        $this->actingAs($admin)->put(route('admin.project-categories.update', $category), [
            'name' => 'Design System 2',
            'description' => 'Shared UI components.',
            'is_active' => '1',
        ])->assertRedirect(route('admin.project-categories.index'));

        $category->refresh();
        $this->assertSame('Design System 2', $category->name);
        $this->assertTrue($category->is_active);

        $this->actingAs($admin)->get(route('admin.project-categories.edit', $category))
            ->assertOk()
            ->assertSee('Design System 2');

        $this->actingAs($admin)->delete(route('admin.project-categories.destroy', $category))
            ->assertRedirect(route('admin.project-categories.index'));

        $this->assertModelMissing($category);
    }

    public function test_a_category_that_still_has_projects_cannot_be_deleted(): void
    {
        $category = ProjectCategory::factory()->create();
        Project::factory()->create(['project_category_id' => $category->id]);

        $this->actingAs($this->admin())
            ->delete(route('admin.project-categories.destroy', $category))
            ->assertSessionHas('error');

        $this->assertModelExists($category);
    }

    public function test_category_names_are_unique(): void
    {
        ProjectCategory::factory()->create(['name' => 'Duplicate Me']);

        $this->actingAs($this->admin())
            ->post(route('admin.project-categories.store'), ['name' => 'Duplicate Me'])
            ->assertSessionHasErrors('name');
    }

    public function test_employees_without_the_permission_cannot_manage_categories(): void
    {
        $employee = User::factory()->create();
        $employee->roles()->attach(Role::where('name', 'employee')->firstOrFail());

        $this->actingAs($employee->fresh())
            ->get(route('admin.project-categories.index'))
            ->assertForbidden();
    }
}
