<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\DashboardController;
use App\Http\Controllers\Api\LearnedProblemController;
use App\Http\Controllers\Api\ProblemAttachmentController;
use App\Http\Controllers\Api\ProblemController;
use App\Http\Controllers\Api\ProfileController;
use App\Http\Controllers\Api\ProjectAttachmentController;
use App\Http\Controllers\Api\ProjectCategoryController;
use App\Http\Controllers\Api\ProjectController;
use App\Http\Controllers\Api\ProjectMemberController;
use App\Http\Controllers\Api\SearchController;
use App\Http\Controllers\Api\UserController;
use Illuminate\Support\Facades\Route;

Route::post('login', [AuthController::class, 'login'])->middleware('throttle:10,1');

// Signed, time-limited links so any client (browser <img>, mobile app) can render
// an attachment without sending an Authorization header. The signature is issued
// only to callers that already passed the permission and project visibility checks.
Route::get('attachments/problems/{problem}/{attachment}', [ProblemAttachmentController::class, 'stream'])
    ->middleware('signed')
    ->whereNumber(['problem', 'attachment'])
    ->name('api.problems.attachments.stream');

Route::get('attachments/projects/{project}/{attachment}', [ProjectAttachmentController::class, 'stream'])
    ->middleware('signed')
    ->whereNumber(['project', 'attachment'])
    ->name('api.projects.attachments.stream');

Route::middleware('auth:sanctum')->group(function () {
    Route::get('me', [AuthController::class, 'me']);
    Route::post('logout', [AuthController::class, 'logout']);

    Route::get('dashboard', DashboardController::class);
    Route::get('search', SearchController::class);

    Route::get('profile', [ProfileController::class, 'show']);
    Route::put('profile', [ProfileController::class, 'update']);

    Route::get('project-categories', ProjectCategoryController::class);
    Route::get('users', [UserController::class, 'index'])->middleware('permission:users.view');

    Route::middleware('permission:problems.view')->group(function () {
        Route::get('problems', [ProblemController::class, 'index']);
        Route::get('problems/{problem}', [ProblemController::class, 'show'])->whereNumber('problem');
    });

    Route::post('problems', [ProblemController::class, 'store'])->middleware('permission:problems.create');

    Route::middleware('permission:problems.edit')->group(function () {
        Route::put('problems/{problem}', [ProblemController::class, 'update'])->whereNumber('problem');
        Route::patch('problems/{problem}', [ProblemController::class, 'update'])->whereNumber('problem');
        // PHP does not parse multipart bodies on PUT/PATCH, so multipart updates
        // (with description_media[]/solution_media[]) are also accepted as POST.
        Route::post('problems/{problem}', [ProblemController::class, 'update'])->whereNumber('problem');
        Route::delete('problems/{problem}/attachments/{attachment}', [ProblemAttachmentController::class, 'destroy'])
            ->whereNumber(['problem', 'attachment']);
    });

    Route::delete('problems/{problem}', [ProblemController::class, 'destroy'])
        ->middleware('permission:problems.delete')
        ->whereNumber('problem');

    Route::middleware('permission:problems.learn')->group(function () {
        Route::post('problems/{problem}/learned', [LearnedProblemController::class, 'store'])->whereNumber('problem');
        Route::delete('problems/{problem}/learned', [LearnedProblemController::class, 'destroy'])->whereNumber('problem');
    });

    Route::get('projects', [ProjectController::class, 'index']);
    Route::get('projects/{project}', [ProjectController::class, 'show'])->whereNumber('project');
    Route::get('projects/{project}/problems', [ProjectController::class, 'problems'])->whereNumber('project');

    Route::post('projects', [ProjectController::class, 'store'])->middleware('permission:projects.create');

    Route::middleware('permission:projects.edit')->group(function () {
        Route::put('projects/{project}', [ProjectController::class, 'update'])->whereNumber('project');
        Route::patch('projects/{project}', [ProjectController::class, 'update'])->whereNumber('project');
        // See the note on problem updates: multipart bodies are only parsed on POST.
        Route::post('projects/{project}', [ProjectController::class, 'update'])->whereNumber('project');
        Route::delete('projects/{project}', [ProjectController::class, 'destroy'])->whereNumber('project');

        Route::post('projects/{project}/attachments', [ProjectAttachmentController::class, 'store'])
            ->whereNumber('project');
        Route::delete('projects/{project}/attachments/{attachment}', [ProjectAttachmentController::class, 'destroy'])
            ->whereNumber(['project', 'attachment']);
    });

    Route::middleware('permission:projects.members')->group(function () {
        Route::post('projects/{project}/members', [ProjectMemberController::class, 'store'])->whereNumber('project');
        Route::put('projects/{project}/members/{member}', [ProjectMemberController::class, 'update'])
            ->whereNumber(['project', 'member']);
        Route::patch('projects/{project}/members/{member}', [ProjectMemberController::class, 'update'])
            ->whereNumber(['project', 'member']);
        Route::delete('projects/{project}/members/{member}', [ProjectMemberController::class, 'destroy'])
            ->whereNumber(['project', 'member']);
    });
});
