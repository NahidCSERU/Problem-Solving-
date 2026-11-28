<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\RoleRequest;
use App\Models\Permission;
use App\Models\Role;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Illuminate\View\View;

class RoleController extends Controller
{
    /**
     * Display the roles and their user counts.
     */
    public function index(): View
    {
        $roles = Role::query()
            ->withCount(['users', 'permissions'])
            ->orderByDesc('is_system')
            ->orderBy('label')
            ->get();

        return view('admin.roles.index', compact('roles'));
    }

    /**
     * Show the form for creating a custom role.
     */
    public function create(): View
    {
        return view('admin.roles.create', ['permissions' => $this->permissions()]);
    }

    /**
     * Store a newly created role.
     */
    public function store(RoleRequest $request): RedirectResponse
    {
        $data = $request->validated();

        $role = Role::create([
            'name' => $this->uniqueName($data['label']),
            'label' => $data['label'],
            'description' => $data['description'] ?? null,
            'is_system' => false,
        ]);

        $role->permissions()->sync($data['permissions'] ?? []);

        return redirect()
            ->route('admin.roles.index')
            ->with('success', 'The role was created with its permissions.');
    }

    /**
     * Show the form for editing a role.
     */
    public function edit(Role $role): View
    {
        $role->load('permissions');

        return view('admin.roles.edit', [
            'role' => $role,
            'permissions' => $this->permissions(),
        ]);
    }

    /**
     * Update a role and its permissions.
     */
    public function update(RoleRequest $request, Role $role): RedirectResponse
    {
        $data = $request->validated();

        $role->update([
            'label' => $data['label'],
            'description' => $data['description'] ?? null,
        ]);

        $role->permissions()->sync($data['permissions'] ?? []);

        return redirect()
            ->route('admin.roles.index')
            ->with('success', 'The role was updated.');
    }

    /**
     * Delete a role that is not built in and no longer assigned.
     */
    public function destroy(Role $role): RedirectResponse
    {
        if ($role->is_system) {
            return back()->with('error', 'Built-in roles cannot be deleted.');
        }

        if ($role->users()->exists()) {
            return back()->with('error', 'Reassign the employees holding this role before deleting it.');
        }

        $role->delete();

        return redirect()
            ->route('admin.roles.index')
            ->with('success', 'The role was deleted.');
    }

    /**
     * Permissions for the assignment checkboxes (the form groups them).
     *
     * @return Collection<int, Permission>
     */
    private function permissions()
    {
        return Permission::query()
            ->orderBy('group')
            ->orderBy('label')
            ->get();
    }

    /**
     * Build a unique machine name from the role label.
     */
    private function uniqueName(string $label): string
    {
        $base = Str::slug($label, '_') ?: 'role';
        $name = $base;
        $suffix = 2;

        while (Role::query()->where('name', $name)->exists()) {
            $name = $base.'_'.$suffix++;
        }

        return $name;
    }
}
