<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Problem;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class LearnedProblemController extends Controller
{
    /**
     * Add the problem to the authenticated employee's learned list.
     */
    public function store(Request $request, Problem $problem): JsonResponse
    {
        $changes = $request->user()->learnedProblems()->syncWithoutDetaching([
            $problem->getKey() => ['learned_at' => now()],
        ]);

        return response()->json([
            'data' => [
                'problem_id' => $problem->getKey(),
                'learned' => true,
                'attached' => $changes['attached'] !== [],
                'learners_count' => $problem->learners()->count(),
            ],
        ]);
    }

    /**
     * Remove the problem from the authenticated employee's learned list.
     */
    public function destroy(Request $request, Problem $problem): JsonResponse
    {
        $removed = $request->user()->learnedProblems()->detach($problem->getKey());

        return response()->json([
            'data' => [
                'problem_id' => $problem->getKey(),
                'learned' => false,
                'removed' => $removed > 0,
                'learners_count' => $problem->learners()->count(),
            ],
        ]);
    }
}
