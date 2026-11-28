<?php

namespace App\Http\Controllers;

use App\Models\Problem;
use App\Models\Project;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SearchController extends Controller
{
    /**
     * Search the problems and projects the employee may see by name and ID.
     */
    public function __invoke(Request $request): View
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
                $problems = $problemQuery
                    ->with(['user', 'project'])
                    ->latest()
                    ->take(10)
                    ->get();
            }

            if ($canViewProjects) {
                $projectQuery = Project::query()->visibleTo($user)->search($term);

                $projectTotal = (clone $projectQuery)->count();
                $projects = $projectQuery
                    ->with('category')
                    ->withCount(['members', 'problems'])
                    ->latest()
                    ->take(10)
                    ->get();
            }
        }

        return view('search.index', compact(
            'term',
            'canViewProblems',
            'canViewProjects',
            'problems',
            'problemTotal',
            'projects',
            'projectTotal',
        ));
    }
}
