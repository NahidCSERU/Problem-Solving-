<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreProblemRequest;
use App\Http\Requests\UpdateProblemRequest;
use App\Http\Resources\ProblemResource;
use App\Models\Problem;
use App\Models\Project;
use App\Support\ProblemWriter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class ProblemController extends Controller
{
    /**
     * List problems with optional search, sorting and pagination.
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $sortable = [
            'id' => 'id',
            'created' => 'created_at',
            'edited' => 'updated_at',
        ];

        $sort = (string) $request->query('sort', 'created');
        $direction = strtolower((string) $request->query('direction', 'desc')) === 'asc' ? 'asc' : 'desc';
        $search = trim((string) $request->query('search', ''));
        $perPage = min(50, max(1, (int) $request->query('per_page', 15)));

        $problems = Problem::query()
            ->with(['user', 'project'])
            ->when($search !== '', fn ($query) => $query->search($search))
            ->orderBy($sortable[$sort] ?? 'created_at', $direction)
            ->paginate($perPage)
            ->withQueryString();

        return ProblemResource::collection($problems);
    }

    /**
     * Show a single problem with its media.
     */
    public function show(Problem $problem): ProblemResource
    {
        return new ProblemResource($problem->load(['user', 'project', 'attachments.uploader']));
    }

    /**
     * Create a problem with its cover image and section media.
     */
    public function store(StoreProblemRequest $request, ProblemWriter $writer): JsonResponse
    {
        $validated = $request->validated();
        $project = $this->projectFrom($request, $validated['project_id'] ?? null);

        $problem = $writer->create(
            $validated,
            $project,
            $request->user(),
            $request->file('image'),
            $writer->mediaFrom($request)
        );

        return response()->json([
            'data' => new ProblemResource($problem->load(['user', 'project', 'attachments'])),
        ], 201);
    }

    /**
     * Update a problem, optionally replacing its cover image and adding media.
     */
    public function update(UpdateProblemRequest $request, Problem $problem, ProblemWriter $writer): ProblemResource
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

        return new ProblemResource($problem->load(['user', 'project', 'attachments']));
    }

    /**
     * Delete a problem and its stored files.
     */
    public function destroy(Problem $problem, ProblemWriter $writer): JsonResponse
    {
        $writer->delete($problem);

        return response()->json(null, 204);
    }

    /**
     * Resolve the requested project, aborting when the employee may not use it.
     */
    private function projectFrom(Request $request, mixed $projectId): ?Project
    {
        if (blank($projectId)) {
            return null;
        }

        $project = Project::accessibleFor($request->user())->whereKey((int) $projectId)->first();

        abort_unless($project, 403, 'You cannot add a problem to that project.');

        return $project;
    }
}
