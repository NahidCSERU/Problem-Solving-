@extends('layouts.app')

@section('title', $user->name)

@section('content')
    @include('partials.profile-header', [
        'user' => $user,
        'backUrl' => route('admin.users.index'),
        'backLabel' => 'All employees',
        'editUrl' => auth()->user()->hasPermission('users.manage') ? route('admin.users.edit', $user) : null,
        'editLabel' => 'Edit employee',
    ])

    <div class="row g-3 mb-4">
        <div class="col-6 col-lg-4">
            <div class="card stat-card stat-card--success border-0 shadow-sm">
                <div class="card-body p-3 p-lg-4">
                    <div class="d-flex align-items-start justify-content-between gap-2 mb-1">
                        <span class="section-label">Learned problems</span>
                        <span class="stat-icon"><i class="bi bi-bookmark-check" aria-hidden="true"></i></span>
                    </div>
                    <div class="stat-value">{{ $stats['learned'] }}</div>
                    <div class="text-muted small">of {{ $stats['total'] }} {{ Str::plural('problem', $stats['total']) }}</div>
                </div>
            </div>
        </div>

        <div class="col-6 col-lg-4">
            <div class="card stat-card stat-card--primary border-0 shadow-sm">
                <div class="card-body p-3 p-lg-4">
                    <div class="d-flex align-items-start justify-content-between gap-2 mb-1">
                        <span class="section-label">Learning progress</span>
                        <span class="stat-icon"><i class="bi bi-graph-up-arrow" aria-hidden="true"></i></span>
                    </div>
                    <div class="stat-value mb-2">{{ $stats['percent'] }}%</div>
                    @include('partials.progress', ['percent' => $stats['percent']])
                </div>
            </div>
        </div>

        <div class="col-12 col-lg-4">
            <div class="card stat-card stat-card--info border-0 shadow-sm">
                <div class="card-body p-3 p-lg-4">
                    <div class="d-flex align-items-start justify-content-between gap-2 mb-1">
                        <span class="section-label">Problems submitted</span>
                        <span class="stat-icon"><i class="bi bi-send" aria-hidden="true"></i></span>
                    </div>
                    <div class="stat-value">{{ $submitted->total() }}</div>
                    <div class="text-muted small">recorded by this employee</div>
                </div>
            </div>
        </div>
    </div>

    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3 mt-4">
        <h2 class="h6 fw-semibold mb-0">Projects</h2>
        <span class="text-muted small">
            {{ $projectAssignments->count() }} {{ Str::plural('project', $projectAssignments->count()) }}
        </span>
    </div>

    <div class="card border-0 shadow-sm mb-4">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th scope="col" class="ps-2">Project</th>
                        <th scope="col" class="d-none d-md-table-cell">Type</th>
                        <th scope="col">Employee role</th>
                        <th scope="col" class="col-status">Status</th>
                        <th scope="col" class="d-none d-lg-table-cell col-date">Start</th>
                        <th scope="col" class="d-none d-lg-table-cell col-date">Expected end</th>
                        <th scope="col" class="text-end pe-2 col-actions">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($projectAssignments as $assignment)
                        @php($project = $assignment['project'])
                        <tr>
                            <td class="ps-2">
                                <span class="fw-semibold text-body d-block text-truncate">{{ $project->name }}</span>

                                <div class="d-md-none text-muted problem-dates mt-1">
                                    <div>{{ $project->category?->name ?? 'No category' }}</div>
                                    <div>
                                        {{ $project->start_date?->format('M j, y') ?? 'No start' }}
                                        &rarr;
                                        {{ $project->expected_end_date?->format('M j, y') ?? 'No end' }}
                                    </div>
                                </div>
                            </td>

                            <td class="d-none d-md-table-cell">
                                <span class="badge text-bg-light border fw-normal">
                                    {{ $project->category?->name ?? 'Uncategorised' }}
                                </span>
                            </td>

                            <td>
                                @forelse ($assignment['roles'] as $roleName)
                                    <span class="badge rounded-pill text-bg-light border fw-normal">{{ $roleName }}</span>
                                @empty
                                    <span class="text-muted small">No role</span>
                                @endforelse
                            </td>

                            <td>
                                <span class="badge rounded-pill border fw-normal {{ $project->statusBadgeClass() }}">
                                    {{ $project->statusLabel() }}
                                </span>
                            </td>

                            <td class="d-none d-lg-table-cell text-muted small text-nowrap">
                                {{ $project->start_date?->format('M j, Y') ?? '—' }}
                            </td>

                            <td class="d-none d-lg-table-cell text-muted small text-nowrap">
                                {{ $project->expected_end_date?->format('M j, Y') ?? '—' }}
                            </td>

                            <td class="text-end pe-2">
                                @if ($assignment['canView'])
                                    <a href="{{ route('projects.show', $project) }}"
                                       class="btn btn-sm btn-outline-secondary"
                                       title="View project"
                                       aria-label="View {{ $project->name }}">
                                        <i class="bi bi-eye" aria-hidden="true"></i>
                                        <span class="d-none d-xl-inline ms-1">View</span>
                                    </a>
                                @else
                                    <span class="text-muted small" title="You do not have access to this project">
                                        <i class="bi bi-lock" aria-hidden="true"></i>
                                    </span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center py-5">
                                <div class="text-muted">
                                    <i class="bi bi-kanban fs-1 d-block mb-2 text-secondary"></i>
                                    This employee is not assigned to any project yet.
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <h2 class="h6 fw-semibold mb-0">Learned problems</h2>
        <span class="text-muted small">{{ $learned->total() }} {{ Str::plural('record', $learned->total()) }}</span>
    </div>

    @include('partials.learned-table', [
        'learned' => $learned,
        'canRemove' => false,
        'emptyMessage' => 'This employee has not added any problems to their learned list yet.',
    ])

    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3 mt-4">
        <h2 class="h6 fw-semibold mb-0">Submitted problems</h2>
        <span class="text-muted small">{{ $submitted->total() }} {{ Str::plural('record', $submitted->total()) }}</span>
    </div>

    <div class="card border-0 shadow-sm">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th scope="col" class="ps-2 col-id">Problem ID</th>
                        <th scope="col">Problem</th>
                        <th scope="col" class="d-none d-md-table-cell col-date">Created</th>
                        <th scope="col" class="text-end pe-2 col-actions">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($submitted as $problem)
                        <tr>
                            <td class="ps-2"><span class="font-monospace small text-muted">{{ $problem->id }}</span></td>
                            <td>
                                <a href="{{ route('problems.show', $problem) }}" class="fw-semibold text-body text-decoration-none">
                                    {{ $problem->title }}
                                </a>
                                <div class="d-md-none text-muted problem-dates mt-1">
                                    Created {{ $problem->created_at->format('M j, y') }}
                                </div>
                            </td>
                            <td class="d-none d-md-table-cell text-muted small text-nowrap">
                                {{ $problem->created_at->format('M j, Y') }}
                            </td>
                            <td class="text-end pe-2">
                                <a href="{{ route('problems.show', $problem) }}" class="btn btn-sm btn-outline-secondary"
                                   title="View" aria-label="View {{ $problem->title }}">
                                    <i class="bi bi-eye"></i>
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="text-center py-5">
                                <div class="text-muted">
                                    <i class="bi bi-journal fs-1 d-block mb-2 text-secondary"></i>
                                    This employee has not submitted any problems yet.
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    @if ($submitted->hasPages())
        <div class="d-flex justify-content-end mt-3">{{ $submitted->links() }}</div>
    @endif

    @if (auth()->user()->hasPermission('users.manage') && ! $user->is(auth()->user()))
        <div class="card border-0 shadow-sm mt-4">
            <div class="card-body p-4 d-flex flex-wrap justify-content-between align-items-center gap-2">
                <div>
                    <h2 class="h6 fw-semibold mb-1">Delete this account</h2>
                    <p class="text-muted small mb-0">Their learned list is removed and problems they submitted are kept without an author.</p>
                </div>

                <form action="{{ route('admin.users.destroy', $user) }}" method="POST"
                      onsubmit="return confirm('Delete this employee account? This action cannot be undone.');">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="btn btn-outline-danger">
                        <i class="bi bi-trash3 me-1"></i>Delete account
                    </button>
                </form>
            </div>
        </div>
    @endif
@endsection
