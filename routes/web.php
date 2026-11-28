<?php

use App\Http\Controllers\Admin\PermissionController;
use App\Http\Controllers\Admin\ProjectCategoryController;
use App\Http\Controllers\Admin\RoleController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\LearnedProblemController;
use App\Http\Controllers\ProblemAttachmentController;
use App\Http\Controllers\ProblemController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ProjectAttachmentController;
use App\Http\Controllers\ProjectController;
use App\Http\Controllers\ProjectMemberController;
use App\Http\Controllers\ProjectRoleController;
use App\Http\Controllers\SearchController;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => redirect()->route(auth()->check() ? 'dashboard' : 'login'));

Route::middleware('guest')->group(function () {
    Route::get('login', [LoginController::class, 'create'])->name('login');
    Route::post('login', [LoginController::class, 'store'])->name('login.store');
});

Route::post('logout', [LoginController::class, 'destroy'])
    ->middleware('auth')
    ->name('logout');

Route::middleware('auth')->group(function () {
    Route::get('dashboard', DashboardController::class)->name('dashboard');

    Route::get('search', SearchController::class)->name('search.index');

    Route::get('profile', [ProfileController::class, 'show'])->name('profile.show');
    Route::get('profile/edit', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('profile', [ProfileController::class, 'update'])->name('profile.update');

    Route::middleware('permission:problems.learn')->group(function () {
        Route::post('problems/{problem}/learned', [LearnedProblemController::class, 'store'])->name('problems.learn');
        Route::delete('problems/{problem}/learned', [LearnedProblemController::class, 'destroy'])->name('problems.unlearn');
    });

    Route::get('problems', [ProblemController::class, 'index'])
        ->middleware('permission:problems.view')
        ->name('problems.index');
    Route::get('problems/create', [ProblemController::class, 'create'])
        ->middleware('permission:problems.create')
        ->name('problems.create');
    Route::post('problems', [ProblemController::class, 'store'])
        ->middleware('permission:problems.create')
        ->name('problems.store');
    Route::get('problems/{problem}', [ProblemController::class, 'show'])
        ->middleware('permission:problems.view')
        ->name('problems.show');
    Route::get('problems/{problem}/edit', [ProblemController::class, 'edit'])
        ->middleware('permission:problems.edit')
        ->name('problems.edit');
    Route::put('problems/{problem}', [ProblemController::class, 'update'])
        ->middleware('permission:problems.edit')
        ->name('problems.update');
    Route::delete('problems/{problem}', [ProblemController::class, 'destroy'])
        ->middleware('permission:problems.delete')
        ->name('problems.destroy');

    Route::get('problems/{problem}/attachments/{attachment}', [ProblemAttachmentController::class, 'stream'])
        ->middleware('permission:problems.view')
        ->whereNumber(['problem', 'attachment'])
        ->name('problems.attachments.stream');
    Route::delete('problems/{problem}/attachments/{attachment}', [ProblemAttachmentController::class, 'destroy'])
        ->middleware('permission:problems.edit')
        ->whereNumber(['problem', 'attachment'])
        ->name('problems.attachments.destroy');

    Route::get('projects', [ProjectController::class, 'index'])->name('projects.index');
    Route::get('projects/create', [ProjectController::class, 'create'])
        ->middleware('permission:projects.create')
        ->name('projects.create');
    Route::post('projects', [ProjectController::class, 'store'])
        ->middleware('permission:projects.create')
        ->name('projects.store');
    Route::get('projects/{project}', [ProjectController::class, 'show'])
        ->whereNumber('project')
        ->name('projects.show');
    Route::get('projects/{project}/edit', [ProjectController::class, 'edit'])
        ->middleware('permission:projects.edit')
        ->whereNumber('project')
        ->name('projects.edit');
    Route::put('projects/{project}', [ProjectController::class, 'update'])
        ->middleware('permission:projects.edit')
        ->whereNumber('project')
        ->name('projects.update');
    Route::delete('projects/{project}', [ProjectController::class, 'destroy'])
        ->middleware('permission:projects.delete')
        ->whereNumber('project')
        ->name('projects.destroy');

    Route::prefix('projects/{project}')
        ->whereNumber('project')
        ->name('projects.')
        ->group(function () {
            Route::get('attachments/{attachment}', [ProjectAttachmentController::class, 'stream'])
                ->whereNumber('attachment')
                ->name('attachments.stream');

            Route::middleware('permission:projects.members')->group(function () {
                Route::post('members', [ProjectMemberController::class, 'store'])->name('members.store');
                Route::put('members/{member}', [ProjectMemberController::class, 'update'])
                    ->whereNumber('member')
                    ->name('members.update');
                Route::delete('members/{member}', [ProjectMemberController::class, 'destroy'])
                    ->whereNumber('member')
                    ->name('members.destroy');
                Route::post('roles', [ProjectRoleController::class, 'store'])->name('roles.store');
                Route::put('roles/{role}', [ProjectRoleController::class, 'update'])
                    ->whereNumber('role')
                    ->name('roles.update');
                Route::delete('roles/{role}', [ProjectRoleController::class, 'destroy'])
                    ->whereNumber('role')
                    ->name('roles.destroy');
            });

            Route::middleware('permission:projects.edit')->group(function () {
                Route::post('attachments', [ProjectAttachmentController::class, 'store'])->name('attachments.store');
                Route::delete('attachments/{attachment}', [ProjectAttachmentController::class, 'destroy'])
                    ->whereNumber('attachment')
                    ->name('attachments.destroy');
            });
        });

    Route::prefix('admin')->name('admin.')->group(function () {
        Route::middleware('permission:users.view')->group(function () {
            Route::get('users', [UserController::class, 'index'])->name('users.index');
        });

        Route::middleware('permission:users.manage')->group(function () {
            // Declared before `users/{user}` so "create" is not bound as an ID.
            Route::get('users/create', [UserController::class, 'create'])->name('users.create');
            Route::post('users', [UserController::class, 'store'])->name('users.store');
        });

        Route::middleware('permission:users.view')->group(function () {
            Route::get('users/{user}', [UserController::class, 'show'])->whereNumber('user')->name('users.show');
        });

        Route::middleware('permission:users.manage')->group(function () {
            Route::get('users/{user}/edit', [UserController::class, 'edit'])->whereNumber('user')->name('users.edit');
            Route::put('users/{user}', [UserController::class, 'update'])->whereNumber('user')->name('users.update');
            Route::delete('users/{user}', [UserController::class, 'destroy'])->whereNumber('user')->name('users.destroy');
        });

        Route::middleware('permission:roles.manage')->group(function () {
            Route::resource('roles', RoleController::class)->except(['show']);
            Route::resource('permissions', PermissionController::class)->except(['show']);
        });

        Route::middleware('permission:projects.categories')->group(function () {
            Route::resource('project-categories', ProjectCategoryController::class)
                ->except(['show'])
                ->parameters(['project-categories' => 'category']);
        });
    });
});
