<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Project;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    /**
     * Learning and project totals for the authenticated employee.
     */
    public function __invoke(Request $request): JsonResponse
    {
        $user = $request->user();

        $canViewProblems = $user->hasPermission('problems.view');
        $hasProjectAccess = $user->hasAnyPermission(['projects.view', 'projects.create'])
            || $user->projects()->exists();

        $learning = $canViewProblems ? [
            ...$user->learningStats(),
            'submitted' => $user->problems()->count(),
            'role' => $user->roles->first()?->label,
        ] : null;

        $projects = null;

        if ($hasProjectAccess) {
            $visible = Project::query()->visibleTo($user);

            $projects = [
                'total' => (clone $visible)->count(),
                'pending' => (clone $visible)->where('status', Project::STATUS_PENDING)->count(),
                'in_progress' => (clone $visible)->where('status', Project::STATUS_IN_PROGRESS)->count(),
                'completed' => (clone $visible)->where('status', Project::STATUS_COMPLETED)->count(),
                'on_hold' => (clone $visible)->where('status', Project::STATUS_ON_HOLD)->count(),
            ];
        }

        return response()->json([
            'data' => [
                'learning' => $learning,
                'projects' => $projects,
            ],
        ]);
    }
}
