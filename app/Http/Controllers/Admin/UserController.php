<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreUserRequest;
use App\Http\Requests\Admin\UpdateUserRequest;
use App\Models\Permission;
use App\Models\Problem;
use App\Models\Project;
use App\Models\ProjectMember;
use App\Models\Role;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class UserController extends Controller
{
    /**
     * Display the employee list with their learning progress.
     */
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('search', ''));
        $role = (string) $request->query('role', '');

        $users = User::query()
            ->with('roles')
            ->withCount('learnedProblems')
            ->when($search !== '', function ($query) use ($search) {
                $term = '%'.addcslashes($search, '%_\\').'%';

                $query->where(function ($query) use ($term) {
                    $query->where('name', 'like', $term)
                        ->orWhere('email', 'like', $term)
                        ->orWhere('employee_code', 'like', $term);
                });
            })
            ->when($role !== '', fn ($query) => $query->whereHas('roles', fn ($q) => $q->where('name', $role)))
            ->orderBy('name')
            ->paginate(10)
            ->withQueryString();

        $totalProblems = Problem::query()->count();
        $roles = Role::query()->orderBy('label')->get();

        return view('admin.users.index', compact('users', 'totalProblems', 'roles', 'search', 'role'));
    }

    /**
     * Show the form for adding a new employee.
     */
    public function create(): View
    {
        return view('admin.users.create', [
            'roles' => Role::query()->orderBy('label')->get(),
            'permissions' => Permission::query()->orderBy('group')->orderBy('label')->get(),
        ]);
    }

    /**
     * Store a newly created employee.
     */
    public function store(StoreUserRequest $request): RedirectResponse
    {
        $data = $request->validated();

        $user = User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'employee_code' => $data['employee_code'] ?? null,
            'designation' => $data['designation'] ?? null,
            'department' => $data['department'] ?? null,
            'phone' => $data['phone'] ?? null,
            'password' => $data['password'],
            'is_active' => $request->boolean('is_active'),
            'email_verified_at' => now(),
        ]);

        $user->roles()->sync($data['roles'] ?? []);
        $user->directPermissions()->sync($data['permissions'] ?? []);

        return redirect()
            ->route('admin.users.show', $user)
            ->with('success', 'The employee account was created.');
    }

    /**
     * Display an employee's profile, project involvement, learned problems and progress.
     */
    public function show(Request $request, User $user): View
    {
        $user->load('roles');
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

        $projectAssignments = $this->projectAssignmentsFor($user, $request->user());

        return view('admin.users.show', compact('user', 'stats', 'learned', 'submitted', 'projectAssignments'));
    }

    /**
     * The employee's project responsibilities grouped per project, together
     * with whether the viewer may open that project's details.
     *
     * @return Collection<int, array{project: Project, roles: Collection<int, string>, canView: bool}>
     */
    private function projectAssignmentsFor(User $employee, User $viewer): Collection
    {
        $viewerCanViewAll = $viewer->hasPermission('projects.view');
        $viewerProjectIds = $viewerCanViewAll
            ? []
            : $viewer->projectAssignments()->pluck('project_id')->all();

        return $employee->projectAssignments()
            ->with(['project.category', 'role'])
            ->get()
            ->filter(fn (ProjectMember $member) => $member->project !== null)
            ->groupBy('project_id')
            ->map(function (Collection $memberships) use ($viewerCanViewAll, $viewerProjectIds) {
                $project = $memberships->first()->project;

                return [
                    'project' => $project,
                    'roles' => $memberships->pluck('role.name')->filter()->unique()->values(),
                    'canView' => $viewerCanViewAll || in_array($project->getKey(), $viewerProjectIds, true),
                ];
            })
            ->sortBy(fn (array $assignment) => mb_strtolower($assignment['project']->name))
            ->values();
    }

    /**
     * Show the form for editing an employee.
     */
    public function edit(Request $request, User $user): View
    {
        $user->load(['roles', 'directPermissions']);

        return view('admin.users.edit', [
            'user' => $user,
            'roles' => Role::query()->orderBy('label')->get(),
            'permissions' => Permission::query()->orderBy('group')->orderBy('label')->get(),
            'editingSelf' => $user->is($request->user()),
        ]);
    }

    /**
     * Update an employee's details, roles and permissions.
     */
    public function update(UpdateUserRequest $request, User $user): RedirectResponse
    {
        $data = $request->validated();
        $editingSelf = $user->is($request->user());

        if ($editingSelf && ! $request->boolean('is_active')) {
            return back()
                ->withInput()
                ->withErrors(['is_active' => 'You cannot deactivate your own account.']);
        }

        $attributes = [
            'name' => $data['name'],
            'email' => $data['email'],
            'employee_code' => $data['employee_code'] ?? null,
            'designation' => $data['designation'] ?? null,
            'department' => $data['department'] ?? null,
            'phone' => $data['phone'] ?? null,
            'is_active' => $request->boolean('is_active'),
        ];

        if (! blank($data['password'] ?? null)) {
            $attributes['password'] = $data['password'];
        }

        $user->fill($attributes)->save();

        // An administrator cannot change their own access levels, so they
        // cannot lock themselves out of the administration screens.
        if (! $editingSelf) {
            $user->roles()->sync($data['roles'] ?? []);
            $user->directPermissions()->sync($data['permissions'] ?? []);
        }

        return redirect()
            ->route('admin.users.show', $user)
            ->with('success', 'The employee account was updated.');
    }

    /**
     * Delete an employee account and detach their records.
     */
    public function destroy(Request $request, User $user): RedirectResponse
    {
        if ($user->is($request->user())) {
            return back()->with('error', 'You cannot delete your own account.');
        }

        DB::transaction(function () use ($user) {
            Problem::query()->where('user_id', $user->getKey())->update(['user_id' => null]);
            $user->delete();
        });

        return redirect()
            ->route('admin.users.index')
            ->with('success', 'The employee account was deleted.');
    }
}
