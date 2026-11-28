<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\RespondsToXhr;
use App\Http\Requests\StoreProblemRequest;
use App\Http\Requests\UpdateProblemRequest;
use App\Models\Problem;
use App\Models\Project;
use App\Models\User;
use App\Support\ProblemWriter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class ProblemController extends Controller
{
    use RespondsToXhr;

    /**
     * Display a paginated, searchable and sortable listing of the problems.
     */
    public function index(Request $request): View
    {
        $sortable = [
            'id' => 'id',
            'created' => 'created_at',
            'edited' => 'updated_at',
        ];

        $sort = (string) $request->query('sort', 'created');
        $direction = strtolower((string) $request->query('direction', 'desc')) === 'asc' ? 'asc' : 'desc';
        $search = trim((string) $request->query('search', ''));

        $problems = Problem::query()
            ->with(['user', 'project'])
            ->when($search !== '', fn ($query) => $query->search($search))
            ->orderBy($sortable[$sort] ?? 'created_at', $direction)
            ->paginate(10)
            ->withQueryString();

        $learnedIds = $request->user()->learnedProblems()->pluck('problems.id')->all();

        return view('problems.index', compact('problems', 'sort', 'direction', 'search', 'learnedIds'));
    }

    /**
     * Show the form for creating a new problem.
     */
    public function create(Request $request): View
    {
        return view('problems.create', [
            'projects' => $this->projectOptions($request->user()),
        ]);
    }

    /**
     * Store a newly created problem in storage.
     */
    public function store(StoreProblemRequest $request, ProblemWriter $writer): RedirectResponse|JsonResponse
    {
        $validated = $request->validated();
        $project = $this->projectFrom($request, $validated['project_id'] ?? null);

        $writer->create(
            $validated,
            $project,
            $request->user(),
            $request->file('image'),
            $writer->mediaFrom($request)
        );

        return $this->redirectWithSuccess(
            $request,
            route('problems.index'),
            'The problem and its solution were created successfully.'
        );
    }

    /**
     * Display the specified problem.
     */
    public function show(Request $request, Problem $problem): View
    {
        $problem->load(['user', 'project', 'attachments.uploader']);

        $learned = $request->user()->hasLearned($problem);
        $learnersCount = $problem->learners()->count();

        return view('problems.show', compact('problem', 'learned', 'learnersCount'));
    }

    /**
     * Show the form for editing the specified problem.
     */
    public function edit(Request $request, Problem $problem): View
    {
        $problem->load('attachments');

        return view('problems.edit', [
            'problem' => $problem,
            'projects' => $this->projectOptions($request->user(), $problem),
        ]);
    }

    /**
     * Update the specified problem in storage.
     */
    public function update(UpdateProblemRequest $request, Problem $problem, ProblemWriter $writer): RedirectResponse|JsonResponse
    {
        $validated = $request->validated();
        $project = $this->projectFrom($request, $validated['project_id'] ?? null);

        $writer->update(
            $problem,
            $validated,
            $project,
            $request->file('image'),
            $writer->mediaFrom($request),
            $request->user()
        );

        return $this->redirectWithSuccess(
            $request,
            route('problems.index'),
            'The problem and its solution were updated successfully.'
        );
    }

    /**
     * Remove the specified problem from storage.
     */
    public function destroy(Problem $problem, ProblemWriter $writer): RedirectResponse
    {
        $writer->delete($problem);

        return redirect()
            ->route('problems.index')
            ->with('success', 'The record was deleted successfully.');
    }

    /**
     * Resolve the requested project, aborting when the employee may not use it.
     *
     * @param  mixed  $projectId
     */
    private function projectFrom(Request $request, $projectId): ?Project
    {
        if (blank($projectId)) {
            return null;
        }

        $project = Project::accessibleFor($request->user())->whereKey((int) $projectId)->first();

        abort_unless($project, 403, 'You cannot add a problem to that project.');

        return $project;
    }

    /**
     * The projects the employee may link a problem to.
     *
     * @return Collection<int, Project>
     */
    private function projectOptions(User $user, ?Problem $problem = null): Collection
    {
        $projects = Project::accessibleFor($user)->orderBy('name')->get(['id', 'name']);

        if ($problem?->project_id && ! $projects->contains('id', $problem->project_id)) {
            $current = $problem->project()->first(['id', 'name']);

            if ($current) {
                $projects->push($current);
            }
        }

        return $projects->sortBy('name')->values();
    }
}
