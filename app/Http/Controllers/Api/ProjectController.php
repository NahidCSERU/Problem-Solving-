<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreProjectRequest;
use App\Http\Requests\UpdateProjectRequest;
use App\Http\Resources\ProblemResource;
use App\Http\Resources\ProjectResource;
use App\Models\Project;
use App\Support\ProjectWriter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class ProjectController extends Controller
{
    /**
     * List the projects the employee may see.
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $user = $request->user();

        $search = trim((string) $request->query('search', ''));
        $status = (string) $request->query('status', '');
        $status = array_key_exists($status, Project::STATUSES) ? $status : '';
        $category = (string) $request->query('category', '');
        $perPage = min(50, max(1, (int) $request->query('per_page', 15)));

        $projects = Project::query()
            ->visibleTo($user)
            ->with('category')
            ->withCount(['members', 'problems', 'attachments'])
            ->when($search !== '', fn ($query) => $query->search($search))
            ->when($status !== '', fn ($query) => $query->where('status', $status))
            ->when(ctype_digit($category), fn ($query) => $query->where('project_category_id', (int) $category))
            ->latest()
            ->paginate($perPage)
            ->withQueryString();

        return ProjectResource::collection($projects);
    }

    /**
     * Show a project with its team and attachments.
     */
    public function show(Request $request, Project $project): ProjectResource
    {
        $this->authorizeView($request, $project);

        $project->load([
            'category',
            'creator',
            'roles',
            'attachments.uploader',
            'members.user',
            'members.role',
        ])->loadCount(['members', 'problems']);

        return new ProjectResource($project);
    }

    /**
     * Create a project with its team and attachments.
     */
    public function store(StoreProjectRequest $request, ProjectWriter $writer): JsonResponse
    {
        $data = $request->validated();

        $project = $writer->create(
            $data,
            $data['members'] ?? [],
            (array) $request->file('attachments', []),
            $request->user()
        );

        return response()->json([
            'data' => new ProjectResource($project->load(['category', 'creator'])->loadCount(['members', 'problems'])),
        ], 201);
    }

    /**
     * Update a project, recording the changes in its history.
     */
    public function update(UpdateProjectRequest $request, Project $project, ProjectWriter $writer): ProjectResource
    {
        $writer->update(
            $project,
            $request->validated(),
            (array) $request->file('attachments', []),
            $request->user()
        );

        return new ProjectResource($project->load(['category', 'creator', 'attachments'])->loadCount(['members', 'problems']));
    }

    /**
     * Delete a project together with its stored files.
     */
    public function destroy(Project $project, ProjectWriter $writer): JsonResponse
    {
        $writer->delete($project);

        return response()->json(null, 204);
    }

    /**
     * List the problems reported against the project.
     */
    public function problems(Request $request, Project $project): AnonymousResourceCollection
    {
        $this->authorizeView($request, $project);

        $perPage = min(50, max(1, (int) $request->query('per_page', 15)));

        $problems = $project->problems()
            ->with('user')
            ->latest()
            ->paginate($perPage, ['*'], 'page')
            ->withQueryString();

        return ProblemResource::collection($problems);
    }

    /**
     * Abort unless the employee may open the project.
     */
    private function authorizeView(Request $request, Project $project): void
    {
        abort_unless(
            $project->canBeViewedBy($request->user()),
            403,
            'You do not have access to this project.'
        );
    }
}
