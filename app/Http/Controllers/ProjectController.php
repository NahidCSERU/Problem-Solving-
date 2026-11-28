<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\RespondsToXhr;
use App\Http\Requests\StoreProjectRequest;
use App\Http\Requests\UpdateProjectRequest;
use App\Models\Project;
use App\Models\ProjectCategory;
use App\Models\User;
use App\Support\ProjectWriter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ProjectController extends Controller
{
    use RespondsToXhr;

    /**
     * Display the project dashboard with stats, search and filters.
     */
    public function index(Request $request): View
    {
        $user = $request->user();

        $search = trim((string) $request->query('search', ''));
        $status = (string) $request->query('status', '');
        $status = array_key_exists($status, Project::STATUSES) ? $status : '';
        $category = (string) $request->query('category', '');

        $visible = Project::query()->visibleTo($user);

        $stats = [
            'total' => (clone $visible)->count(),
            'pending' => (clone $visible)->where('status', Project::STATUS_PENDING)->count(),
            'in_progress' => (clone $visible)->where('status', Project::STATUS_IN_PROGRESS)->count(),
            'completed' => (clone $visible)->where('status', Project::STATUS_COMPLETED)->count(),
            'on_hold' => (clone $visible)->where('status', Project::STATUS_ON_HOLD)->count(),
        ];

        $projects = (clone $visible)
            ->with('category')
            ->withCount(['members', 'problems', 'attachments'])
            ->when($search !== '', fn ($query) => $query->search($search))
            ->when($status !== '', fn ($query) => $query->where('status', $status))
            ->when(ctype_digit($category), fn ($query) => $query->where('project_category_id', (int) $category))
            ->latest()
            ->paginate(9)
            ->withQueryString();

        $categories = ProjectCategory::query()->orderBy('name')->get(['id', 'name', 'is_active']);

        return view('projects.index', compact('projects', 'stats', 'categories', 'search', 'status', 'category'));
    }

    /**
     * Show the form for creating a new project.
     */
    public function create(): View
    {
        return view('projects.create', [
            'categories' => ProjectCategory::query()->active()->orderBy('name')->get(),
            'employees' => User::query()->where('is_active', true)->orderBy('name')->get(['id', 'name', 'email', 'designation']),
            'defaultRoles' => Project::DEFAULT_ROLES,
        ]);
    }

    /**
     * Store a newly created project with its attachments and first members.
     */
    public function store(StoreProjectRequest $request, ProjectWriter $writer): RedirectResponse|JsonResponse
    {
        $data = $request->validated();

        $project = $writer->create(
            $data,
            $data['members'] ?? [],
            (array) $request->file('attachments', []),
            $request->user()
        );

        return $this->redirectWithSuccess(
            $request,
            route('projects.show', $project),
            'The project was created successfully.'
        );
    }

    /**
     * Display the project details, members, attachments, problems and history.
     */
    public function show(Request $request, Project $project): View
    {
        $user = $request->user();

        abort_unless($project->canBeViewedBy($user), 403, 'You do not have access to this project.');

        $project->load([
            'category',
            'creator',
            'roles' => fn ($query) => $query->withCount('members'),
        ]);

        $members = $project->members()
            ->with(['user', 'role'])
            ->get()
            ->sortBy(fn ($member) => mb_strtolower((string) $member->role?->name))
            ->groupBy(fn ($member) => $member->role?->name ?? 'Unassigned');

        $attachments = $project->attachments()->with('uploader')->get();

        $problems = $project->problems()
            ->with('user')
            ->latest()
            ->paginate(10, ['*'], 'problem_page')
            ->withQueryString();

        $activities = $project->activities()
            ->with('user')
            ->paginate(15, ['*'], 'activity_page')
            ->withQueryString();

        $learnedIds = $user->learnedProblems()->pluck('problems.id')->all();
        $canManageMembers = $project->canManageMembers($user);
        $employees = $canManageMembers
            ? User::query()->where('is_active', true)->orderBy('name')->get(['id', 'name', 'email'])
            : collect();

        return view('projects.show', compact(
            'project',
            'members',
            'attachments',
            'problems',
            'activities',
            'learnedIds',
            'canManageMembers',
            'employees',
        ));
    }

    /**
     * Show the form for editing a project.
     */
    public function edit(Project $project): View
    {
        $project->load('attachments');

        $categories = ProjectCategory::query()
            ->where(function ($query) use ($project) {
                $query->where('is_active', true);

                if ($project->project_category_id) {
                    $query->orWhere('id', $project->project_category_id);
                }
            })
            ->orderBy('name')
            ->get();

        return view('projects.edit', compact('project', 'categories'));
    }

    /**
     * Update a project, recording every relevant change in its history.
     */
    public function update(UpdateProjectRequest $request, Project $project, ProjectWriter $writer): RedirectResponse|JsonResponse
    {
        $writer->update(
            $project,
            $request->validated(),
            (array) $request->file('attachments', []),
            $request->user()
        );

        return $this->redirectWithSuccess(
            $request,
            route('projects.show', $project),
            'The project was updated successfully.'
        );
    }

    /**
     * Delete a project together with its stored files.
     */
    public function destroy(Project $project, ProjectWriter $writer): RedirectResponse
    {
        $name = $project->name;

        $writer->delete($project);

        return redirect()
            ->route('projects.index')
            ->with('success', 'The project "'.$name.'" was deleted.');
    }
}
