@extends('layouts.app')

@section('title', 'Projects')

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <div class="d-flex align-items-center gap-3">
            <span class="page-title-icon page-title-icon--violet" aria-hidden="true"><i class="bi bi-kanban"></i></span>
            <div>
                <h1 class="h3 fw-semibold mb-1">Projects</h1>
                <p class="text-muted mb-0">Every project, its team and the problems reported against it.</p>
            </div>
        </div>

        <div class="d-flex flex-wrap gap-2">
            @if (auth()->user()->hasPermission('projects.categories'))
                <a href="{{ route('admin.project-categories.index') }}" class="btn btn-light border">
                    <i class="bi bi-tags me-1"></i>Categories
                </a>
            @endif

            @if (auth()->user()->hasPermission('projects.create'))
                <a href="{{ route('projects.create') }}" class="btn btn-primary">
                    <i class="bi bi-plus-lg me-1"></i>New project
                </a>
            @endif
        </div>
    </div>

    <div class="row g-3 mb-4 row-cols-2 row-cols-md-3 row-cols-xl-5">
        @php
            $statCards = [
                ['key' => 'total', 'label' => 'Total projects', 'icon' => 'bi-kanban', 'status' => '', 'accent' => 'primary'],
                ['key' => 'pending', 'label' => 'Pending', 'icon' => 'bi-hourglass-split', 'status' => \App\Models\Project::STATUS_PENDING, 'accent' => 'warning'],
                ['key' => 'in_progress', 'label' => 'In progress', 'icon' => 'bi-arrow-repeat', 'status' => \App\Models\Project::STATUS_IN_PROGRESS, 'accent' => 'info'],
                ['key' => 'completed', 'label' => 'Completed', 'icon' => 'bi-check2-circle', 'status' => \App\Models\Project::STATUS_COMPLETED, 'accent' => 'success'],
                ['key' => 'on_hold', 'label' => 'On hold', 'icon' => 'bi-pause-circle', 'status' => \App\Models\Project::STATUS_ON_HOLD, 'accent' => 'slate'],
            ];
        @endphp

        @foreach ($statCards as $card)
            <div>
                <a href="{{ route('projects.index', array_filter(['status' => $card['status'], 'search' => $search, 'category' => $category])) }}"
                   class="card stat-card stat-card--{{ $card['accent'] }} border-0 shadow-sm text-decoration-none text-body h-100">
                    <div class="card-body p-3 p-lg-4">
                        <div class="d-flex align-items-start justify-content-between gap-2 mb-2">
                            <span class="section-label">{{ $card['label'] }}</span>
                            <span class="stat-icon"><i class="bi {{ $card['icon'] }}" aria-hidden="true"></i></span>
                        </div>
                        <div class="stat-value">{{ $stats[$card['key']] }}</div>
                    </div>
                </a>
            </div>
        @endforeach
    </div>

    <div class="card border-0 shadow-sm mb-3">
        <div class="card-body p-3">
            <form method="GET" action="{{ route('projects.index') }}" class="row g-2 align-items-center">
                <div class="col-12 col-lg-5">
                    <div class="input-group input-group-sm">
                        <span class="input-group-text bg-white text-muted"><i class="bi bi-search"></i></span>
                        <input type="search" name="search" value="{{ $search }}" class="form-control"
                               placeholder="Search project name, ID or description" aria-label="Search projects">
                    </div>
                </div>

                <div class="col-6 col-lg-3">
                    <select name="status" class="form-select form-select-sm" aria-label="Filter by status">
                        <option value="">All statuses</option>
                        @foreach (\App\Models\Project::STATUSES as $value => $label)
                            <option value="{{ $value }}" @selected($status === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="col-6 col-lg-2">
                    <select name="category" class="form-select form-select-sm" aria-label="Filter by category">
                        <option value="">All categories</option>
                        @foreach ($categories as $categoryOption)
                            <option value="{{ $categoryOption->id }}" @selected((string) $category === (string) $categoryOption->id)>
                                {{ $categoryOption->name }}@unless ($categoryOption->is_active) (inactive) @endunless
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="col-12 col-lg-2 d-flex gap-2">
                    <button type="submit" class="btn btn-sm btn-secondary flex-grow-1">Filter</button>
                    @if ($search !== '' || $status !== '' || $category !== '')
                        <a href="{{ route('projects.index') }}" class="btn btn-sm btn-light border">Reset</a>
                    @endif
                </div>
            </form>
        </div>
    </div>

    @if ($search !== '' || $status !== '' || $category !== '')
        <div class="alert alert-light border d-flex flex-wrap justify-content-between align-items-center gap-2 py-2" role="status">
            <div class="small">
                Showing {{ $projects->total() }} {{ Str::plural('project', $projects->total()) }} matching the current filters.
            </div>
            <a href="{{ route('projects.index') }}" class="btn btn-sm btn-light border">Clear filters</a>
        </div>
    @endif

    @if ($projects->isEmpty())
        <div class="card border-0 shadow-sm">
            <div class="card-body text-center py-5">
                <i class="bi bi-kanban fs-1 d-block mb-2 text-secondary"></i>
                @if ($search !== '' || $status !== '' || $category !== '')
                    <p class="text-muted mb-3">No projects match the current filters.</p>
                    <a href="{{ route('projects.index') }}" class="btn btn-sm btn-light border">Clear filters</a>
                @elseif (auth()->user()->hasPermission('projects.create'))
                    <p class="text-muted mb-3">No projects yet. Create the first one to get started.</p>
                    <a href="{{ route('projects.create') }}" class="btn btn-sm btn-primary">
                        <i class="bi bi-plus-lg me-1"></i>Create a project
                    </a>
                @else
                    <p class="text-muted mb-0">
                        You are not assigned to any project yet. A project manager can add you to a project and give you a responsibility.
                    </p>
                @endif
            </div>
        </div>
    @else
        <div class="row g-3">
            @foreach ($projects as $project)
                <div class="col-md-6 col-xl-4">
                    <div class="card border-0 shadow-sm h-100 hover-lift">
                        <div class="card-body p-4 d-flex flex-column">
                            <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-2">
                                <span class="badge rounded-pill text-bg-light border fw-normal">
                                    <i class="bi bi-tag me-1"></i>{{ $project->category?->name ?? 'No category' }}
                                </span>
                                <span class="badge rounded-pill border fw-normal {{ $project->statusBadgeClass() }}">
                                    {{ $project->statusLabel() }}
                                </span>
                            </div>

                            <h2 class="h6 fw-semibold mb-2">
                                <a href="{{ route('projects.show', $project) }}" class="text-body text-decoration-none">
                                    {{ $project->name }}
                                </a>
                            </h2>

                            <p class="text-muted small mb-3">
                                {{ Str::limit(trim(strip_tags($project->description ?? '')), 110) ?: 'No description yet.' }}
                            </p>

                            <div class="meta d-flex flex-wrap gap-3 mb-2">
                                <span><i class="bi bi-people me-1"></i>{{ $project->members_count }} {{ Str::plural('member', $project->members_count) }}</span>
                                <span><i class="bi bi-bug me-1"></i>{{ $project->problems_count }} {{ Str::plural('problem', $project->problems_count) }}</span>
                                <span><i class="bi bi-paperclip me-1"></i>{{ $project->attachments_count }}</span>
                            </div>

                            <div class="meta mb-3">
                                @if ($project->start_date || $project->expected_end_date)
                                    <i class="bi bi-calendar3 me-1"></i>
                                    {{ $project->start_date?->format('M j, Y') ?? 'Not started' }}
                                    &rarr;
                                    {{ $project->expected_end_date?->format('M j, Y') ?? 'No end date' }}
                                @else
                                    <i class="bi bi-calendar3 me-1"></i>No schedule set
                                @endif
                            </div>

                            <div class="mt-auto d-flex justify-content-between align-items-center">
                                <span class="meta">
                                    @if ($project->durationLabel())
                                        <i class="bi bi-hourglass-split me-1"></i>{{ $project->durationLabel() }}
                                    @else
                                        &nbsp;
                                    @endif
                                </span>

                                <div class="d-inline-flex align-items-center action-group">
                                    <a href="{{ route('projects.show', $project) }}" class="btn btn-sm btn-outline-secondary"
                                       title="View project" aria-label="View {{ $project->name }}">
                                        <i class="bi bi-eye"></i>
                                    </a>

                                    @if (auth()->user()->hasPermission('projects.edit'))
                                        <a href="{{ route('projects.edit', $project) }}" class="btn btn-sm btn-outline-primary"
                                           title="Edit project" aria-label="Edit {{ $project->name }}">
                                            <i class="bi bi-pencil-square"></i>
                                        </a>
                                    @endif
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>

        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mt-3">
            <div class="text-muted small">
                Showing {{ $projects->firstItem() }}&ndash;{{ $projects->lastItem() }} of {{ $projects->total() }}
            </div>

            @if ($projects->hasPages())
                <div>{{ $projects->links() }}</div>
            @endif
        </div>
    @endif
@endsection
