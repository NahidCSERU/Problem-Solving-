@extends('layouts.app')

@section('title', 'Dashboard')

@section('content')
    <section class="dashboard-hero mb-4">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
        <div>
            <h1 class="h3 fw-semibold mb-1">Welcome back, {{ Str::before($user->name, ' ') }}</h1>
            <p class="text-muted mb-0">
                @if ($projectStats && $canViewProblems)
                    Your learning progress and project activity in one place.
                @elseif ($projectStats)
                    Your projects, their status and what needs attention.
                @elseif ($canViewProblems)
                    Your learning progress and the latest problems in one place.
                @else
                    Your account at a glance.
                @endif
            </p>
        </div>

        <div class="d-flex flex-wrap gap-2">
            @if ($projectStats)
                <a href="{{ route('projects.index') }}" class="btn btn-light border">
                    <i class="bi bi-kanban me-1"></i>Projects
                </a>
            @endif

            @if ($canViewProblems)
                <a href="{{ route('problems.index') }}" class="btn btn-light border">
                    <i class="bi bi-list-ul me-1"></i>All problems
                </a>
            @endif

            @if ($user->hasPermission('problems.create'))
                <a href="{{ route('problems.create') }}" class="btn btn-primary">
                    <i class="bi bi-plus-lg me-1"></i>Add problem
                </a>
            @endif
        </div>
        </div>
    </section>

    @if ($projectStats)
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
            <h2 class="h6 fw-semibold mb-0 section-heading section-heading--projects">Project overview</h2>
        </div>

        <div class="row g-3 mb-4 row-cols-2 row-cols-md-3 row-cols-xl-5">
            @php
                $projectCards = [
                    ['key' => 'total', 'label' => 'Total projects', 'icon' => 'bi-kanban', 'status' => '', 'accent' => 'primary'],
                    ['key' => 'pending', 'label' => 'Pending', 'icon' => 'bi-hourglass-split', 'status' => \App\Models\Project::STATUS_PENDING, 'accent' => 'warning'],
                    ['key' => 'in_progress', 'label' => 'In progress', 'icon' => 'bi-arrow-repeat', 'status' => \App\Models\Project::STATUS_IN_PROGRESS, 'accent' => 'info'],
                    ['key' => 'completed', 'label' => 'Completed', 'icon' => 'bi-check2-circle', 'status' => \App\Models\Project::STATUS_COMPLETED, 'accent' => 'success'],
                    ['key' => 'on_hold', 'label' => 'On hold', 'icon' => 'bi-pause-circle', 'status' => \App\Models\Project::STATUS_ON_HOLD, 'accent' => 'slate'],
                ];
            @endphp

            @foreach ($projectCards as $card)
                <div>
                    <a href="{{ route('projects.index', array_filter(['status' => $card['status']])) }}"
                       class="card stat-card stat-card--{{ $card['accent'] }} border-0 shadow-sm text-decoration-none text-body h-100">
                        <div class="card-body p-3 p-lg-4">
                            <div class="d-flex align-items-start justify-content-between gap-2 mb-2">
                                <span class="section-label">{{ $card['label'] }}</span>
                                <span class="stat-icon"><i class="bi {{ $card['icon'] }}" aria-hidden="true"></i></span>
                            </div>
                            <div class="stat-value">{{ $projectStats[$card['key']] }}</div>
                        </div>
                    </a>
                </div>
            @endforeach
        </div>
    @endif

    @if ($canViewProblems && $stats)
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
            <h2 class="h6 fw-semibold mb-0 section-heading section-heading--learning">Learning overview</h2>
            <a href="{{ route('profile.show') }}" class="small text-decoration-none">My profile</a>
        </div>

        <div class="row g-3 mb-4">
            <div class="col-6 col-lg-3">
                <div class="card stat-card stat-card--success border-0 shadow-sm">
                    <div class="card-body p-3 p-lg-4">
                        <div class="d-flex align-items-start justify-content-between gap-2 mb-2">
                            <span class="section-label">Learned</span>
                            <span class="stat-icon"><i class="bi bi-bookmark-check" aria-hidden="true"></i></span>
                        </div>
                        <div class="stat-value">{{ $stats['learned'] }}</div>
                        <div class="text-muted small">of {{ $stats['total'] }} {{ Str::plural('problem', $stats['total']) }}</div>
                    </div>
                </div>
            </div>

            <div class="col-6 col-lg-3">
                <div class="card stat-card stat-card--primary border-0 shadow-sm">
                    <div class="card-body p-3 p-lg-4">
                        <div class="d-flex align-items-start justify-content-between gap-2 mb-2">
                            <span class="section-label">Progress</span>
                            <span class="stat-icon"><i class="bi bi-graph-up-arrow" aria-hidden="true"></i></span>
                        </div>
                        <div class="stat-value">{{ $stats['percent'] }}%</div>
                        <div class="mt-2">@include('partials.progress', ['percent' => $stats['percent']])</div>
                    </div>
                </div>
            </div>

            <div class="col-6 col-lg-3">
                <div class="card stat-card stat-card--info border-0 shadow-sm">
                    <div class="card-body p-3 p-lg-4">
                        <div class="d-flex align-items-start justify-content-between gap-2 mb-2">
                            <span class="section-label">My submissions</span>
                            <span class="stat-icon"><i class="bi bi-send" aria-hidden="true"></i></span>
                        </div>
                        <div class="stat-value">{{ $submittedCount }}</div>
                        <div class="text-muted small">problems recorded by me</div>
                    </div>
                </div>
            </div>

            <div class="col-6 col-lg-3">
                <div class="card stat-card stat-card--violet border-0 shadow-sm">
                    <div class="card-body p-3 p-lg-4">
                        <div class="d-flex align-items-start justify-content-between gap-2 mb-2">
                            <span class="section-label">My role</span>
                            <span class="stat-icon"><i class="bi bi-person-badge" aria-hidden="true"></i></span>
                        </div>
                        <div class="stat-value fs-5">{{ $user->roles->first()?->label ?? 'Unassigned' }}</div>
                        <div class="text-muted small text-truncate">{{ $user->designation ?? $user->email }}</div>
                    </div>
                </div>
            </div>
        </div>
    @endif

    @if ($projectStats && $canViewProblems)
        <div class="row g-4">
            <div class="col-lg-6">
                @include('partials.recent-projects', ['projects' => $recentProjects])
            </div>

            <div class="col-lg-6">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-body p-4">
                        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                            <h2 class="h6 fw-semibold mb-0 d-flex align-items-center gap-2">
                                <span class="section-icon section-icon--danger" aria-hidden="true"><i class="bi bi-bug"></i></span>
                                Recent problems
                            </h2>
                            <a href="{{ route('problems.index') }}" class="small text-decoration-none">Show all problems</a>
                        </div>

                        @if ($recentProblems->isEmpty())
                            <p class="text-muted small mb-0">No problems have been recorded yet.</p>
                        @else
                            <div class="list-group list-group-flush">
                                @foreach ($recentProblems as $problem)
                                    <div class="list-group-item px-0 d-flex align-items-center gap-3">
                                        <div class="min-w-0 flex-grow-1">
                                            <a href="{{ route('problems.show', $problem) }}"
                                               class="fw-semibold text-body text-decoration-none d-block text-truncate">
                                                {{ $problem->title }}
                                            </a>
                                            <div class="meta text-truncate">
                                                ID {{ $problem->id }}
                                                &middot; {{ $problem->created_at->format('M j, Y') }}
                                                &middot; {{ $problem->user?->name ?? 'Unknown author' }}
                                            </div>
                                        </div>

                                        @if ($user->hasPermission('problems.learn'))
                                            @if (in_array($problem->id, $learnedIds, true))
                                                <span class="badge rounded-pill text-bg-success-subtle text-success border border-success-subtle">
                                                    <i class="bi bi-check2 me-1"></i>Learned
                                                </span>
                                            @else
                                                <form action="{{ route('problems.learn', $problem) }}" method="POST" class="flex-shrink-0">
                                                    @csrf
                                                    <button type="submit" class="btn btn-sm btn-outline-primary" title="Add to learned list">
                                                        <i class="bi bi-bookmark-plus"></i>
                                                    </button>
                                                </form>
                                            @endif
                                        @endif
                                    </div>
                                @endforeach
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>

        <div class="card border-0 shadow-sm mt-4">
            <div class="card-body p-4">
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                    <h2 class="h6 fw-semibold mb-0 d-flex align-items-center gap-2">
                        <span class="section-icon section-icon--success" aria-hidden="true"><i class="bi bi-bookmark-check"></i></span>
                        My recent learning
                    </h2>
                    <a href="{{ route('profile.show') }}" class="small text-decoration-none">My profile</a>
                </div>

                @if ($recentLearning->isEmpty())
                    <p class="text-muted small mb-0">
                        Nothing learned yet. Open a problem and add it to your learned list.
                    </p>
                @else
                    <div class="list-group list-group-flush">
                        @foreach ($recentLearning as $problem)
                            <div class="list-group-item px-0">
                                <a href="{{ route('problems.show', $problem) }}"
                                   class="fw-semibold text-body text-decoration-none d-block text-truncate">
                                    {{ $problem->title }}
                                </a>
                                <div class="meta">
                                    Learned {{ $problem->pivot->learned_at ? \Illuminate\Support\Carbon::parse($problem->pivot->learned_at)->diffForHumans() : 'recently' }}
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>
    @elseif ($projectStats)
        @include('partials.recent-projects', ['projects' => $recentProjects])
    @elseif ($canViewProblems)
        <div class="row g-4">
            <div class="col-lg-7">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-body p-4">
                        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                            <h2 class="h6 fw-semibold mb-0 d-flex align-items-center gap-2">
                                <span class="section-icon section-icon--danger" aria-hidden="true"><i class="bi bi-bug"></i></span>
                                Recent problems
                            </h2>
                            <a href="{{ route('problems.index') }}" class="small text-decoration-none">Show all problems</a>
                        </div>

                        @if ($recentProblems->isEmpty())
                            <p class="text-muted small mb-0">No problems have been recorded yet.</p>
                        @else
                            <div class="list-group list-group-flush">
                                @foreach ($recentProblems as $problem)
                                    <div class="list-group-item px-0 d-flex align-items-center gap-3">
                                        <div class="min-w-0 flex-grow-1">
                                            <a href="{{ route('problems.show', $problem) }}"
                                               class="fw-semibold text-body text-decoration-none d-block text-truncate">
                                                {{ $problem->title }}
                                            </a>
                                            <div class="meta text-truncate">
                                                ID {{ $problem->id }}
                                                &middot; {{ $problem->created_at->format('M j, Y') }}
                                                &middot; {{ $problem->user?->name ?? 'Unknown author' }}
                                            </div>
                                        </div>

                                        @if ($user->hasPermission('problems.learn'))
                                            @if (in_array($problem->id, $learnedIds, true))
                                                <span class="badge rounded-pill text-bg-success-subtle text-success border border-success-subtle">
                                                    <i class="bi bi-check2 me-1"></i>Learned
                                                </span>
                                            @else
                                                <form action="{{ route('problems.learn', $problem) }}" method="POST" class="flex-shrink-0">
                                                    @csrf
                                                    <button type="submit" class="btn btn-sm btn-outline-primary" title="Add to learned list">
                                                        <i class="bi bi-bookmark-plus"></i>
                                                    </button>
                                                </form>
                                            @endif
                                        @endif
                                    </div>
                                @endforeach
                            </div>
                        @endif
                    </div>
                </div>
            </div>

            <div class="col-lg-5">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-body p-4">
                        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                            <h2 class="h6 fw-semibold mb-0 d-flex align-items-center gap-2">
                        <span class="section-icon section-icon--success" aria-hidden="true"><i class="bi bi-bookmark-check"></i></span>
                        My recent learning
                    </h2>
                            <a href="{{ route('profile.show') }}" class="small text-decoration-none">My profile</a>
                        </div>

                        @if ($recentLearning->isEmpty())
                            <p class="text-muted small mb-0">
                                Nothing learned yet. Open a problem and add it to your learned list.
                            </p>
                        @else
                            <div class="list-group list-group-flush">
                                @foreach ($recentLearning as $problem)
                                    <div class="list-group-item px-0">
                                        <a href="{{ route('problems.show', $problem) }}"
                                           class="fw-semibold text-body text-decoration-none d-block text-truncate">
                                            {{ $problem->title }}
                                        </a>
                                        <div class="meta">
                                            Learned {{ $problem->pivot->learned_at ? \Illuminate\Support\Carbon::parse($problem->pivot->learned_at)->diffForHumans() : 'recently' }}
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    @else
        <div class="card border-0 shadow-sm">
            <div class="card-body text-center py-5">
                <i class="bi bi-shield-lock fs-1 d-block mb-2 text-secondary"></i>
                <p class="text-muted mb-3">You do not have access to the problem or project modules yet.</p>
                <a href="{{ route('profile.show') }}" class="btn btn-sm btn-light border">View my profile</a>
            </div>
        </div>
    @endif

    @if ($employeeSnapshot)
        <div class="row g-3 mb-4 mt-1">
            <div class="col-md-4">
                <div class="card stat-card stat-card--info border-0 shadow-sm h-100">
                    <div class="card-body p-3">
                        <div class="d-flex align-items-start justify-content-between gap-2 mb-1">
                            <span class="section-label">Active employees</span>
                            <span class="stat-icon"><i class="bi bi-people" aria-hidden="true"></i></span>
                        </div>
                        <div class="stat-value">{{ $employeeSnapshot['employee_count'] }}</div>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card stat-card stat-card--violet border-0 shadow-sm h-100">
                    <div class="card-body p-3">
                        <div class="d-flex align-items-start justify-content-between gap-2 mb-1">
                            <span class="section-label">Learned records</span>
                            <span class="stat-icon"><i class="bi bi-journal-check" aria-hidden="true"></i></span>
                        </div>
                        <div class="stat-value">{{ $employeeSnapshot['total_learned'] }}</div>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card stat-card stat-card--success border-0 shadow-sm h-100">
                    <div class="card-body p-3">
                        <div class="d-flex align-items-start justify-content-between gap-2 mb-1">
                            <span class="section-label">Average progress</span>
                            <span class="stat-icon"><i class="bi bi-graph-up-arrow" aria-hidden="true"></i></span>
                        </div>
                        <div class="stat-value mb-2">{{ $employeeSnapshot['average_percent'] }}%</div>
                        @include('partials.progress', ['percent' => $employeeSnapshot['average_percent']])
                    </div>
                </div>
            </div>
        </div>

        <div class="card border-0 shadow-sm mt-4">
            <div class="card-body p-4">
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                    <h2 class="h6 fw-semibold mb-0 d-flex align-items-center gap-2">
                        <span class="section-icon section-icon--violet" aria-hidden="true"><i class="bi bi-trophy"></i></span>
                        Top learners
                    </h2>
                    <a href="{{ route('admin.users.index') }}" class="small text-decoration-none">All employees</a>
                </div>

                @if ($employeeSnapshot['top_learners']->isEmpty())
                    <p class="text-muted small mb-0">No employee accounts yet.</p>
                @else
                    <div class="list-group list-group-flush">
                        @foreach ($employeeSnapshot['top_learners'] as $learner)
                            @php($learnerPercent = $stats['total'] > 0 ? (int) round($learner->learned_problems_count / $stats['total'] * 100) : 0)
                            <div class="list-group-item px-0 d-flex align-items-center gap-3">
                                <span class="avatar-circle avatar-sm">{{ $learner->initials() }}</span>
                                <div class="min-w-0 flex-grow-1">
                                    <a href="{{ route('admin.users.show', $learner) }}"
                                       class="fw-semibold text-body text-decoration-none d-block text-truncate">
                                        {{ $learner->name }}
                                    </a>
                                    <div class="meta">{{ $learner->learned_problems_count }} learned &middot; {{ $learnerPercent }}%</div>
                                </div>
                                <div style="width: 90px;">@include('partials.progress', ['percent' => $learnerPercent])</div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>
    @endif
@endsection
