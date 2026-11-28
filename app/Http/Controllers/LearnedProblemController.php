<?php

namespace App\Http\Controllers;

use App\Models\Problem;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class LearnedProblemController extends Controller
{
    /**
     * Add the problem to the authenticated employee's learned list.
     */
    public function store(Request $request, Problem $problem): RedirectResponse
    {
        $changes = $request->user()->learnedProblems()->syncWithoutDetaching([
            $problem->getKey() => ['learned_at' => now()],
        ]);

        if ($changes['attached'] === []) {
            return back()->with('success', 'This problem is already in your learned list.');
        }

        return back()->with('success', 'Added to your learned list.');
    }

    /**
     * Remove the problem from the authenticated employee's learned list.
     */
    public function destroy(Request $request, Problem $problem): RedirectResponse
    {
        $removed = $request->user()->learnedProblems()->detach($problem->getKey());

        return back()->with(
            'success',
            $removed > 0
                ? 'Removed from your learned list.'
                : 'This problem is not in your learned list.'
        );
    }
}
