<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\PermissionRequest;
use App\Models\Permission;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class PermissionController extends Controller
{
    /**
     * Display every permission with the roles that hold it.
     */
    public function index(): View
    {
        $permissions = Permission::query()
            ->withCount('roles')
            ->orderBy('group')
            ->orderBy('label')
            ->get();

        return view('admin.permissions.index', compact('permissions'));
    }

    /**
     * Show the form for creating a custom permission.
     */
    public function create(): View
    {
        return view('admin.permissions.create', [
            'groups' => Permission::query()->whereNotNull('group')->distinct()->orderBy('group')->pluck('group'),
        ]);
    }

    /**
     * Store a newly created permission.
     */
    public function store(PermissionRequest $request): RedirectResponse
    {
        $data = $request->validated();

        Permission::create([
            'name' => $data['name'],
            'label' => $data['label'],
            'group' => $data['group'] ?? null,
        ]);

        return redirect()
            ->route('admin.permissions.index')
            ->with('success', 'The permission was created.');
    }

    /**
     * Show the form for editing a permission.
     */
    public function edit(Permission $permission): View
    {
        return view('admin.permissions.edit', ['permission' => $permission]);
    }

    /**
     * Update a permission.
     */
    public function update(PermissionRequest $request, Permission $permission): RedirectResponse
    {
        $data = $request->validated();

        $permission->update([
            'name' => $data['name'],
            'label' => $data['label'],
            'group' => $data['group'] ?? null,
        ]);

        return redirect()
            ->route('admin.permissions.index')
            ->with('success', 'The permission was updated.');
    }

    /**
     * Delete a custom permission.
     */
    public function destroy(Permission $permission): RedirectResponse
    {
        if ($permission->isCore()) {
            return back()->with('error', 'Core permissions used by the application cannot be deleted.');
        }

        $permission->delete();

        return redirect()
            ->route('admin.permissions.index')
            ->with('success', 'The permission was deleted.');
    }
}
