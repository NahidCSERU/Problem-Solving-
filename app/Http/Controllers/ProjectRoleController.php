<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProjectRoleRequest;
use App\Models\Project;
use App\Models\ProjectRole;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ProjectRoleController extends Controller
{
    /**
     * Create a custom responsibility inside the project.
     */
    public function store(ProjectRoleRequest $request, Project $project): RedirectResponse
    {
        $this->authorizeManage($request, $project);

        $role = $project->roles()->create($request->validated());

        $project->recordActivity('role_created', 'Project role "'.$role->name.'" created', ['role' => $role->name]);

        return back()->with('success', 'The project role "'.$role->name.'" was created.');
    }

    /**
     * Rename a project role.
     */
    public function update(ProjectRoleRequest $request, Project $project, ProjectRole $role): RedirectResponse
    {
        $this->authorizeManage($request, $project);
        abort_unless($role->project_id === $project->getKey(), 404);

        $previous = $role->name;
        $role->update($request->validated());

        $project->recordActivity(
            'role_updated',
            'Project role renamed from "'.$previous.'" to "'.$role->name.'"',
            ['from' => $previous, 'to' => $role->name]
        );

        return back()->with('success', 'The project role was renamed.');
    }

    /**
     * Delete a project role that no member currently holds.
     */
    public function destroy(Request $request, Project $project, ProjectRole $role): RedirectResponse
    {
        $this->authorizeManage($request, $project);
        abort_unless($role->project_id === $project->getKey(), 404);

        if ($role->members()->exists()) {
            return back()->with('error', 'Reassign the members holding "'.$role->name.'" before deleting it.');
        }

        $name = $role->name;
        $role->delete();

        $project->recordActivity('role_deleted', 'Project role "'.$name.'" deleted', ['role' => $name]);

        return back()->with('success', 'The project role "'.$name.'" was deleted.');
    }

    /**
     * Abort unless the employee may manage this project's roles.
     */
    private function authorizeManage(Request $request, Project $project): void
    {
        abort_unless(
            $project->canManageMembers($request->user()),
            403,
            'You cannot manage the roles of this project.'
        );
    }
}
