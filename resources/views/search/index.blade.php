@extends('layouts.app')

@section('title', 'Search')

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-end gap-3 mb-4">
        <div class="d-flex align-items-center gap-3">
            <span class="page-title-icon page-title-icon--info" aria-hidden="true"><i class="bi bi-search"></i></span>
            <div>
                <h1 class="h3 fw-semibold mb-1">Search</h1>
                <p class="text-muted mb-0">Find a project or a problem by its name or ID.</p>
            </div>
        </div>
    </div>

    <form method="GET" action="{{ route('search.index') }}" class="mb-4" role="search">
        <div class="input-group">
            <span class="input-group-text bg-white text-muted"><i class="bi bi-search"></i></span>
            <input type="search"
                   name="search"
                   value="{{ $term }}"
                   class="form-control"
                   placeholder="Project name, problem title or ID"
                   aria-label="Search projects and problems by name or ID">
            <button type="submit" class="btn btn-primary">Search</button>
        </div>
    </form>

    @if ($term === '')
        <div class="card border-0 shadow-sm">
            <div class="card-body p-4 text-center text-muted">
                <i class="bi bi-search fs-3 d-block mb-2"></i>
                <p class="mb-0">Enter a name or an ID to search across projects and problems.</p>
            </div>
        </div>
    @elseif (! $canViewProjects && ! $canViewProblems)
        <div class="card border-0 shadow-sm">
            <div class="card-body p-4 text-center text-muted">
                <i class="bi bi-lock fs-3 d-block mb-2"></i>
                <p class="mb-0">You do not have access to problems or projects yet.</p>
            </div>
        </div>
    @else
        <div class="alert alert-light border small py-2 mb-4" role="status">
            {{ $projectTotal + $problemTotal }}
            {{ Str::plural('result', $projectTotal + $problemTotal) }} for
            <strong>{{ $term }}</strong>
        </div>

        <div class="row g-4">
            @if ($canViewProjects)
                <div class="{{ $canViewProblems ? 'col-lg-6' : 'col-12' }}">
                    <div class="card border-0 shadow-sm h-100">
                        <div class="card-body p-4">
                            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                                <h2 class="h6 fw-semibold mb-0">
                                    Projects
                                    <span class="badge text-bg-light border fw-normal ms-1">{{ $projectTotal }}</span>
                                </h2>

                                @if ($projectTotal > $projects->count())
                                    <a href="{{ route('projects.index', ['search' => $term]) }}"
                                       class="btn btn-sm btn-light border">
                                        Show all projects
                                    </a>
                                @endif
                            </div>

                            @if ($projects->isEmpty())
                                <p class="text-muted small mb-0">
                                    No projects match &ldquo;{{ $term }}&rdquo;.
                                </p>
                            @else
                                <div class="d-flex flex-column gap-2">
                                    @foreach ($projects as $project)
                                        <div class="d-flex flex-wrap align-items-center gap-2 list-row py-2">
                                            <span class="badge rounded-pill text-bg-light border font-monospace fw-normal">
                                                ID {{ $project->id }}
                                            </span>

                                            <div class="min-w-0 flex-grow-1">
                                                <a href="{{ route('projects.show', $project) }}"
                                                   class="fw-semibold text-body text-decoration-none d-block text-truncate">
                                                    {{ $project->name }}
                                                </a>
                                                <div class="meta">
                                                    {{ $project->category?->name ?? 'No category' }}
                                                    &middot; {{ $project->members_count }} {{ Str::plural('member', $project->members_count) }}
                                                    &middot; {{ $project->problems_count }} {{ Str::plural('problem', $project->problems_count) }}
                                                </div>
                                            </div>

                                            <span class="badge rounded-pill border fw-normal {{ $project->statusBadgeClass() }}">
                                                {{ $project->statusLabel() }}
                                            </span>
                                        </div>
                                    @endforeach
                                </div>
                            @endif
                        </div>
                    </div>
                </div>
            @endif

            @if ($canViewProblems)
                <div class="{{ $canViewProjects ? 'col-lg-6' : 'col-12' }}">
                    <div class="card border-0 shadow-sm h-100">
                        <div class="card-body p-4">
                            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                                <h2 class="h6 fw-semibold mb-0">
                                    Problems
                                    <span class="badge text-bg-light border fw-normal ms-1">{{ $problemTotal }}</span>
                                </h2>

                                @if ($problemTotal > $problems->count())
                                    <a href="{{ route('problems.index', ['search' => $term]) }}"
                                       class="btn btn-sm btn-light border">
                                        Show all problems
                                    </a>
                                @endif
                            </div>

                            @if ($problems->isEmpty())
                                <p class="text-muted small mb-0">
                                    No problems match &ldquo;{{ $term }}&rdquo;.
                                </p>
                            @else
                                <div class="d-flex flex-column gap-2">
                                    @foreach ($problems as $problem)
                                        <div class="d-flex flex-wrap align-items-center gap-2 list-row py-2">
                                            <span class="badge rounded-pill text-bg-light border font-monospace fw-normal">
                                                ID {{ $problem->id }}
                                            </span>

                                            <div class="min-w-0 flex-grow-1">
                                                <a href="{{ route('problems.show', $problem) }}"
                                                   class="fw-semibold text-body text-decoration-none d-block text-truncate">
                                                    {{ $problem->title }}
                                                </a>
                                                <div class="meta">
                                                    <i class="bi bi-person me-1"></i>{{ $problem->user?->name ?? 'Unknown author' }}
                                                    &middot; {{ $problem->created_at->format('M j, Y') }}
                                                    @if ($problem->project)
                                                        &middot; <i class="bi bi-kanban me-1"></i>{{ $problem->project->name }}
                                                    @endif
                                                </div>
                                            </div>

                                            <a href="{{ route('problems.show', $problem) }}"
                                               class="btn btn-sm btn-outline-secondary"
                                               title="View problem" aria-label="View {{ $problem->title }}">
                                                <i class="bi bi-eye"></i>
                                            </a>
                                        </div>
                                    @endforeach
                                </div>
                            @endif
                        </div>
                    </div>
                </div>
            @endif
        </div>
    @endif
@endsection
