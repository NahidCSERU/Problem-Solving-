<?php

namespace Tests\Feature;

use App\Models\Permission;
use App\Models\Problem;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class LearnedProblemsTest extends TestCase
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

    public function test_an_employee_can_add_a_problem_to_their_learned_list(): void
    {
        $user = $this->employee();
        $problem = Problem::factory()->create();

        $this->actingAs($user)
            ->post(route('problems.learn', $problem))
            ->assertRedirect();

        $this->assertDatabaseHas('learned_problems', [
            'user_id' => $user->id,
            'problem_id' => $problem->id,
        ]);
        $this->assertNotNull($user->learnedProblems()->first()->pivot->learned_at);
        $this->assertTrue($user->hasLearned($problem));
    }

    public function test_duplicate_learned_entries_are_prevented(): void
    {
        $user = $this->employee();
        $problem = Problem::factory()->create();

        $this->actingAs($user)->post(route('problems.learn', $problem));
        $this->actingAs($user)->post(route('problems.learn', $problem))->assertRedirect();

        $this->assertSame(1, DB::table('learned_problems')
            ->where('user_id', $user->id)
            ->where('problem_id', $problem->id)
            ->count());
    }

    public function test_employees_can_remove_a_problem_from_the_learned_list(): void
    {
        $user = $this->employee();
        $problem = Problem::factory()->create();
        $user->learnedProblems()->attach($problem->id, ['learned_at' => now()]);

        $this->actingAs($user)
            ->delete(route('problems.unlearn', $problem))
            ->assertRedirect();

        $this->assertDatabaseMissing('learned_problems', [
            'user_id' => $user->id,
            'problem_id' => $problem->id,
        ]);
    }

    public function test_the_learned_list_requires_the_learn_permission(): void
    {
        $user = User::factory()->create();
        $user->directPermissions()->attach(Permission::where('name', 'problems.view')->value('id'));
        $problem = Problem::factory()->create();

        $this->actingAs($user->fresh())
            ->post(route('problems.learn', $problem))
            ->assertForbidden();
    }

    public function test_learned_problems_and_progress_are_shown_on_the_profile(): void
    {
        $user = $this->employee();
        $problems = Problem::factory()->count(4)->create();
        $user->learnedProblems()->attach($problems->take(3)->pluck('id'), ['learned_at' => now()]);

        $response = $this->actingAs($user->fresh())->get(route('profile.show'));

        $response->assertOk();
        $response->assertSee($problems[0]->title);

        $stats = $user->fresh()->learningStats();

        $this->assertSame(3, $stats['learned']);
        $this->assertSame(4, $stats['total']);
        $this->assertSame(75, $stats['percent']);
    }

    public function test_problems_show_whether_they_are_learned(): void
    {
        $user = $this->employee();
        $problem = Problem::factory()->create();
        $user->learnedProblems()->attach($problem->id, ['learned_at' => now()]);

        $this->actingAs($user->fresh())
            ->get(route('problems.show', $problem))
            ->assertOk()
            ->assertSee('Learned');
    }
}
