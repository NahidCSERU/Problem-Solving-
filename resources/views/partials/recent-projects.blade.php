<div class="card border-0 shadow-sm h-100">
    <div class="card-body p-4">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
            <h2 class="h6 fw-semibold mb-0 d-flex align-items-center gap-2">
                <span class="section-icon" aria-hidden="true"><i class="bi bi-kanban"></i></span>
                Recent projects
            </h2>
            <a href="{{ route('projects.index') }}" class="small text-decoration-none">Show all projects</a>
        </div>

        @if ($projects->isEmpty())
            <p class="text-muted small mb-0">
                @if (auth()->user()->hasPermission('projects.create'))
                    No projects yet.
                    <a href="{{ route('projects.create') }}">Create the first project</a>.
                @else
                    You are not assigned to any project yet. A project manager can add you from the project page.
                @endif
            </p>
        @else
            <div class="list-group list-group-flush">
                @foreach ($projects as $project)
                    <div class="list-group-item px-0 d-flex align-items-start gap-3">
                        <div class="min-w-0 flex-grow-1">
                            <a href="{{ route('projects.show', $project) }}"
                               class="fw-semibold text-body text-decoration-none d-block text-truncate">
                                {{ $project->name }}
                            </a>

                            <div class="meta text-truncate">
                                {{ $project->category?->name ?? 'No category' }}
                                &middot; {{ $project->members_count }} {{ Str::plural('member', $project->members_count) }}
                                &middot; {{ $project->problems_count }} {{ Str::plural('problem', $project->problems_count) }}
                            </div>

                            <div class="meta text-truncate">
                                {{ $project->start_date?->format('M j, Y') ?? 'No start' }}
                                &rarr;
                                {{ $project->expected_end_date?->format('M j, Y') ?? 'No end' }}
                                @if ($project->durationLabel())
                                    &middot; {{ $project->durationLabel() }}
                                @endif
                            </div>
                        </div>

                        <span class="badge rounded-pill border fw-normal flex-shrink-0 {{ $project->statusBadgeClass() }}">
                            {{ $project->statusLabel() }}
                        </span>
                    </div>
                @endforeach
            </div>
        @endif
    </div>
</div>
