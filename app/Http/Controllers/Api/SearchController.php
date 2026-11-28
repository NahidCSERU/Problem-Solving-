<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\ProblemResource;
use App\Http\Resources\ProjectResource;
use App\Models\Problem;
use App\Models\Project;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SearchController extends Controller
{
    /**
     * Search the visible problems and projects by name and ID.
     */
    public function __invoke(Request $request): JsonResponse
    {
        $user = $request->user();
        $term = trim((string) $request->query('search', ''));

        $canViewProblems = $user->hasPermission('problems.view');
        $canViewProjects = $user->hasAnyPermission(['projects.view', 'projects.create'])
            || $user->projects()->exists();

        $problems = collect();
        $projects = collect();
        $problemTotal = 0;
        $projectTotal = 0;

        if ($term !== '') {
            if ($canViewProblems) {
                $problemQuery = Problem::query()->search($term);

                $problemTotal = (clone $problemQuery)->count();
                $problems = $problemQuery->with(['user', 'project'])->latest()->take(10)->get();
            }

            if ($canViewProjects) {
                $projectQuery = Project::query()->visibleTo($user)->search($term);

                $projectTotal = (clone $projectQuery)->count();
                $projects = $projectQuery->with('category')->withCount(['members', 'problems'])->latest()->take(10)->get();
            }
        }

        return response()->json([
            'data' => [
                'term' => $term,
                'problems' => ProblemResource::collection($problems),
                'projects' => ProjectResource::collection($projects),
                'totals' => [
                    'problems' => $problemTotal,
                    'projects' => $projectTotal,
                ],
            ],
        ]);
    }
}
