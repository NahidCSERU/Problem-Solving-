<?php

namespace Database\Factories;

use App\Models\Project;
use App\Models\ProjectCategory;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Project>
 */
class ProjectFactory extends Factory
{
    protected $model = Project::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $start = fake()->dateTimeBetween('-2 months', 'now');

        return [
            'name' => fake()->unique()->sentence(3),
            'project_category_id' => ProjectCategory::factory(),
            'description' => '<p>'.fake()->paragraph().'</p>',
            'status' => fake()->randomElement(array_keys(Project::STATUSES)),
            'start_date' => $start,
            'expected_end_date' => fake()->dateTimeBetween($start, '+5 months'),
            'created_by' => null,
        ];
    }
}
