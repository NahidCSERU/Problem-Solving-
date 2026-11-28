<?php

namespace App\Http\Controllers;

use App\Models\Problem;
use App\Models\Project;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class DashboardController extends Controller
{
    /**
     * Show a dashboard tailored to the modules the employee can access.
     */
    public function __invoke(Request $request): View
    {
        $user = $request->user();

        $canViewProblems = $user->hasPermission('problems.view');
        $stats = $canViewProblems ? $user->learningStats() : null;
        $learnedIds = $canViewProblems ? $user->learnedProblems()->pluck('problems.id')->all() : [];

        $recentProblems = $canViewProblems
            ? Problem::query()->with('user')->latest()->take(5)->get()
            : collect();

        $recentLearning = $canViewProblems
            ? $user->learnedProblems()->orderByPivot('learned_at', 'desc')->take(5)->get()
            : collect();

        $submittedCount = $canViewProblems ? $user->problems()->count() : 0;

        [$projectStats, $recentProjects] = $this->projectOverview($user);

        $employeeSnapshot = null;

        if ($user->hasPermission('users.view') && $stats !== null) {
            $topLearners = User::query()
                ->where('is_active', true)
                ->withCount('learnedProblems')
                ->orderByDesc('learned_problems_count')
                ->orderBy('name')
                ->take(5)
                ->get();

            $employeeCount = User::query()->where('is_active', true)->count();
            $totalLearnedRecords = DB::table('learned_problems')->count();
            $possibleRecords = $employeeCount * $stats['total'];

            $employeeSnapshot = [
                'employee_count' => $employeeCount,
                'total_learned' => $totalLearnedRecords,
                'average_percent' => $possibleRecords > 0
                    ? (int) round($totalLearnedRecords / $possibleRecords * 100)
                    : 0,
                'top_learners' => $topLearners,
            ];
        }

        return view('dashboard', compact(
            'user',
            'stats',
            'canViewProblems',
            'learnedIds',
            'recentProblems',
            'recentLearning',
            'submittedCount',
            'employeeSnapshot',
            'projectStats',
            'recentProjects',
        ));
    }

    /**
     * Project counters and the most recent projects the employee may see.
     *
     * Returns [null, empty collection] when the employee has no access to the
     * project module and is not a member of any project.
     *
     * @return array{0: array<string, int>|null, 1: Collection<int, Project>}
     */
    private function projectOverview(User $user): array
    {
        $hasProjectPermission = $user->hasAnyPermission(['projects.view', 'projects.create']);

        if (! $hasProjectPermission && ! $user->projects()->exists()) {
            return [null, collect()];
        }

        $visible = Project::query()->visibleTo($user);

        $stats = [
            'total' => (clone $visible)->count(),
            'pending' => (clone $visible)->where('status', Project::STATUS_PENDING)->count(),
            'in_progress' => (clone $visible)->where('status', Project::STATUS_IN_PROGRESS)->count(),
            'completed' => (clone $visible)->where('status', Project::STATUS_COMPLETED)->count(),
            'on_hold' => (clone $visible)->where('status', Project::STATUS_ON_HOLD)->count(),
        ];

        $recentProjects = (clone $visible)
            ->with('category')
            ->withCount(['members', 'problems'])
            ->latest()
            ->take(4)
            ->get();

        return [$stats, $recentProjects];
    }
}
