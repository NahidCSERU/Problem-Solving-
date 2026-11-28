<?php

namespace Database\Seeders;

use App\Models\ProjectCategory;
use Illuminate\Database\Seeder;

class ProjectCategorySeeder extends Seeder
{
    /**
     * Default project categories available to new projects.
     *
     * @var array<string, string>
     */
    public const CATEGORIES = [
        'Web Application' => 'Browser based products and internal web tools.',
        'Mobile Application' => 'Android and iOS applications.',
        'Data & Analytics' => 'Reporting, dashboards and data pipelines.',
        'Infrastructure' => 'Servers, networking and platform work.',
        'Internal Tools' => 'Operational tools used by the team.',
    ];

    /**
     * Seed the default project categories.
     */
    public function run(): void
    {
        foreach (self::CATEGORIES as $name => $description) {
            ProjectCategory::updateOrCreate(
                ['name' => $name],
                ['description' => $description, 'is_active' => true]
            );
        }
    }
}
