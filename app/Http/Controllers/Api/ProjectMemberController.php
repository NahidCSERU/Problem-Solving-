<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\ProjectMemberRequest;
use App\Models\Project;
use App\Models\ProjectMember;
use App\Models\ProjectRole;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class ProjectMemberController extends Controller
{
    /**
     * Assign an employee to one of the project's responsibilities.
     */
    public function store(ProjectMemberRequest $request, Project $project): JsonResponse
    {
        $this->authorizeManage($request, $project);

        $data = $request->validated();
        $role = $this->resolveRole($project, $data);

        if (! $role) {
            throw ValidationException::withMessages([
                'project_role_id' => 'The selected role does not belong to this project.',
            ]);
        }

        $alreadyAssigned = $project->members()
            ->where('user_id', $data['user_id'])
            ->where('project_role_id', $role->getKey())
            ->exists();

        if ($alreadyAssigned) {
            throw ValidationException::withMessages([
                'user_id' => 'That employee already holds this responsibility on the project.',
            ]);
        }

        $member = $project->members()->create([
            'project_role_id' => $role->getKey(),
            'user_id' => (int) $data['user_id'],
            'assigned_by' => $request->user()->getKey(),
        ]);

        $member->load(['user', 'role']);

        $project->recordActivity(
            'member_added',
            ($member->user?->name ?? 'An employee').' was assigned as '.$role->name,
            ['user_id' => $member->user_id, 'role' => $role->name]
        );

        return response()->json(['data' => $this->payload($member)], 201);
    }

    /**
     * Change the responsibility held by an existing assignment.
     */
    public function update(Request $request, Project $project, ProjectMember $member): JsonResponse
    {
        $this->authorizeManage($request, $project);
        abort_unless($member->project_id === $project->getKey(), 404);

        $data = $request->validate([
            'project_role_id' => ['required', 'integer'],
        ], [
            'project_role_id.required' => 'Choose the new project role.',
        ]);

        $role = $project->roles()->whereKey($data['project_role_id'])->first();

        if (! $role) {
            throw ValidationException::withMessages([
                'project_role_id' => 'The selected role does not belong to this project.',
            ]);
        }

        if ($member->project_role_id === $role->getKey()) {
            return response()->json(['data' => $this->payload($member->load(['user', 'role']))]);
        }

        $duplicate = $project->members()
            ->where('user_id', $member->user_id)
            ->where('project_role_id', $role->getKey())
            ->exists();

        if ($duplicate) {
            throw ValidationException::withMessages([
                'project_role_id' => 'That employee already holds this responsibility.',
            ]);
        }

        $member->load(['user', 'role']);
        $previousRole = $member->role?->name;

        $member->update(['project_role_id' => $role->getKey()]);

        $project->recordActivity(
            'member_role_updated',
            ($member->user?->name ?? 'An employee').' moved from '.($previousRole ?? 'no role').' to '.$role->name,
            ['from' => $previousRole, 'to' => $role->name, 'user_id' => $member->user_id]
        );

        return response()->json(['data' => $this->payload($member->fresh(['user', 'role']))]);
    }

    /**
     * Remove a member's responsibility from the project.
     */
    public function destroy(Request $request, Project $project, ProjectMember $member): JsonResponse
    {
        $this->authorizeManage($request, $project);
        abort_unless($member->project_id === $project->getKey(), 404);

        $member->load(['user', 'role']);

        $name = $member->user?->name ?? 'The employee';
        $roleName = $member->role?->name ?? 'the project';

        $member->delete();

        $project->recordActivity(
            'member_removed',
            $name.' was removed from '.$roleName,
            ['user_id' => $member->user_id, 'role' => $roleName]
        );

        return response()->json(null, 204);
    }

    /**
     * Resolve the requested project role, creating a custom one when a name
     * was given instead of an existing role.
     *
     * @param  array<string, mixed>  $data
     */
    private function resolveRole(Project $project, array $data): ?ProjectRole
    {
        if (! empty($data['project_role_id'])) {
            return $project->roles()->whereKey($data['project_role_id'])->first();
        }

        return ProjectRole::resolveFor($project, (string) ($data['role_name'] ?? ''));
    }

    /**
     * Abort unless the employee may manage assignments on this project.
     */
    private function authorizeManage(Request $request, Project $project): void
    {
        abort_unless(
            $project->canManageMembers($request->user()),
            403,
            'You cannot manage the members of this project.'
        );
    }

    /**
     * The JSON shape of a member assignment.
     *
     * @return array<string, mixed>
     */
    private function payload(ProjectMember $member): array
    {
        return [
            'id' => $member->id,
            'project_id' => $member->project_id,
            'user_id' => $member->user_id,
            'name' => $member->user?->name,
            'email' => $member->user?->email,
            'role' => $member->role?->name,
        ];
    }
}
