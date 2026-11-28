<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ProjectCategoryRequest;
use App\Models\ProjectCategory;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class ProjectCategoryController extends Controller
{
    /**
     * Display the project categories.
     */
    public function index(): View
    {
        $categories = ProjectCategory::query()
            ->withCount('projects')
            ->orderByDesc('is_active')
            ->orderBy('name')
            ->paginate(10);

        return view('admin.project-categories.index', compact('categories'));
    }

    /**
     * Show the form for creating a category.
     */
    public function create(): View
    {
        return view('admin.project-categories.create');
    }

    /**
     * Store a new project category.
     */
    public function store(ProjectCategoryRequest $request): RedirectResponse
    {
        $data = $request->validated();

        ProjectCategory::create([
            'name' => $data['name'],
            'description' => $data['description'] ?? null,
            'is_active' => $request->boolean('is_active'),
        ]);

        return redirect()
            ->route('admin.project-categories.index')
            ->with('success', 'The project category was created.');
    }

    /**
     * Show the form for editing a category.
     */
    public function edit(ProjectCategory $category): View
    {
        return view('admin.project-categories.edit', compact('category'));
    }

    /**
     * Update an existing category.
     */
    public function update(ProjectCategoryRequest $request, ProjectCategory $category): RedirectResponse
    {
        $data = $request->validated();

        $category->update([
            'name' => $data['name'],
            'description' => $data['description'] ?? null,
            'is_active' => $request->boolean('is_active'),
        ]);

        return redirect()
            ->route('admin.project-categories.index')
            ->with('success', 'The project category was updated.');
    }

    /**
     * Delete a category that is no longer used by a project.
     */
    public function destroy(ProjectCategory $category): RedirectResponse
    {
        if ($category->projects()->exists()) {
            return back()->with('error', 'Move the projects in "'.$category->name.'" to another category before deleting it.');
        }

        $category->delete();

        return redirect()
            ->route('admin.project-categories.index')
            ->with('success', 'The project category was deleted.');
    }
}
