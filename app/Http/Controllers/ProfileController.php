<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProfileUpdateRequest;
use App\Models\Problem;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ProfileController extends Controller
{
    /**
     * Show the authenticated employee's profile, activity and progress.
     */
    public function show(Request $request): View
    {
        $user = $request->user()->load('roles');
        $stats = $user->learningStats();

        $learned = $user->learnedProblems()
            ->orderByPivot('learned_at', 'desc')
            ->paginate(10, ['*'], 'learned_page')
            ->withQueryString();

        $submitted = Problem::query()
            ->where('user_id', $user->getKey())
            ->latest()
            ->paginate(10, ['*'], 'submitted_page')
            ->withQueryString();

        return view('profile.show', compact('user', 'stats', 'learned', 'submitted'));
    }

    /**
     * Show the form for editing the employee's own profile.
     */
    public function edit(Request $request): View
    {
        return view('profile.edit', ['user' => $request->user()]);
    }

    /**
     * Update the employee's own profile details.
     */
    public function update(ProfileUpdateRequest $request): RedirectResponse
    {
        $user = $request->user();
        $data = $request->validated();

        if (blank($data['password'] ?? null)) {
            unset($data['password']);
        }

        $user->fill($data)->save();

        return redirect()
            ->route('profile.show')
            ->with('success', 'Your profile has been updated.');
    }
}
