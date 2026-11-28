<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ProjectCategory;
use Illuminate\Http\JsonResponse;

class ProjectCategoryController extends Controller
{
    /**
     * List every project category with its project count.
     */
    public function __invoke(): JsonResponse
    {
        $categories = ProjectCategory::query()
            ->withCount('projects')
            ->orderByDesc('is_active')
            ->orderBy('name')
            ->get()
            ->map(fn (ProjectCategory $category) => [
                'id' => $category->id,
                'name' => $category->name,
                'description' => $category->description,
                'is_active' => (bool) $category->is_active,
                'projects_count' => $category->projects_count,
            ]);

        return response()->json(['data' => $categories]);
    }
}
