@extends('layouts.app')

@section('title', $project->name)

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <a href="{{ route('projects.index') }}" class="btn btn-sm btn-light border">
            <i class="bi bi-arrow-left me-1"></i>Back to projects
        </a>

        <div class="d-flex flex-wrap align-items-center gap-2">
            @if (auth()->user()->hasPermission('problems.create'))
                <a href="{{ route('problems.create', ['project' => $project->id]) }}" class="btn btn-sm btn-outline-secondary">
                    <i class="bi bi-bug me-1"></i>Add problem
                </a>
            @endif

            @if (auth()->user()->hasPermission('projects.edit'))
                <a href="{{ route('projects.edit', $project) }}" class="btn btn-sm btn-outline-primary">
                    <i class="bi bi-pencil-square me-1"></i>Edit
                </a>
            @endif

            @if (auth()->user()->hasPermission('projects.delete'))
                <form action="{{ route('projects.destroy', $project) }}" method="POST"
                      onsubmit="return confirm('Delete this project? Its attachments, members and activity history will be removed. Its problems stay available without the project link.');">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="btn btn-sm btn-outline-danger">
                        <i class="bi bi-trash3 me-1"></i>Delete
                    </button>
                </form>
            @endif
        </div>
    </div>

    <div class="card border-0 shadow-sm mb-4">
        <div class="card-body p-4 p-lg-5">
            <div class="d-flex flex-wrap align-items-center gap-2 mb-2">
                <span class="badge rounded-pill text-bg-light border fw-normal">
                    <i class="bi bi-tag me-1"></i>{{ $project->category?->name ?? 'No category' }}
                </span>
                <span class="badge rounded-pill border fw-normal {{ $project->statusBadgeClass() }}">
                    {{ $project->statusLabel() }}
                </span>
                <span class="badge rounded-pill text-bg-light border font-monospace fw-normal">ID {{ $project->id }}</span>
            </div>

            <h1 class="h2 fw-semibold mb-3">{{ $project->name }}</h1>

            <div class="d-flex flex-wrap align-items-center gap-3 meta">
                <span>
                    <i class="bi bi-person me-1"></i>
                    {{ $project->creator?->name ?? 'Unknown creator' }}
                </span>
                <span>
                    <i class="bi bi-calendar3 me-1"></i>
                    Created {{ $project->created_at->format('M j, Y') }}
                </span>
                <span>
                    <i class="bi bi-play-circle me-1"></i>
                    Start {{ $project->start_date?->format('M j, Y') ?? 'not set' }}
                </span>
                <span>
                    <i class="bi bi-flag me-1"></i>
                    Expected end {{ $project->expected_end_date?->format('M j, Y') ?? 'not set' }}
                </span>
                <span>
                    <i class="bi bi-hourglass-split me-1"></i>
                    {{ $project->durationLabel() ?? 'Duration not set' }}
                </span>
            </div>
        </div>
    </div>

    <div class="row g-3 mb-4 row-cols-2 row-cols-lg-4">
        <div>
            <div class="card stat-card border-0 shadow-sm">
                <div class="card-body p-3 p-lg-4">
                    <div class="d-flex align-items-start justify-content-between gap-2 mb-2">
                        <span class="section-label">Team members</span>
                        <span class="stat-icon"><i class="bi bi-people"></i></span>
                    </div>
                    <div class="stat-value">{{ $members->flatten()->count() }}</div>
                </div>
            </div>
        </div>
        <div>
            <div class="card stat-card border-0 shadow-sm">
                <div class="card-body p-3 p-lg-4">
                    <div class="d-flex align-items-start justify-content-between gap-2 mb-2">
                        <span class="section-label">Problems</span>
                        <span class="stat-icon"><i class="bi bi-bug"></i></span>
                    </div>
                    <div class="stat-value">{{ $problems->total() }}</div>
                </div>
            </div>
        </div>
        <div>
            <div class="card stat-card border-0 shadow-sm">
                <div class="card-body p-3 p-lg-4">
                    <div class="d-flex align-items-start justify-content-between gap-2 mb-2">
                        <span class="section-label">Attachments</span>
                        <span class="stat-icon"><i class="bi bi-paperclip"></i></span>
                    </div>
                    <div class="stat-value">{{ $attachments->count() }}</div>
                </div>
            </div>
        </div>
        <div>
            <div class="card stat-card border-0 shadow-sm">
                <div class="card-body p-3 p-lg-4">
                    <div class="d-flex align-items-start justify-content-between gap-2 mb-2">
                        <span class="section-label">Duration</span>
                        <span class="stat-icon"><i class="bi bi-calendar-range"></i></span>
                    </div>
                    <div class="stat-value fs-5">{{ $project->durationLabel() ?? '—' }}</div>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-4">
        <div class="col-lg-8">
            <div class="card border-0 shadow-sm mb-4">
                <div class="card-body p-4">
                    <h2 class="article-section-title">
                        <span class="section-accent"></span>Project description
                    </h2>

                    @if ($project->description)
                        <div class="article-body">{!! $project->description !!}</div>
                    @else
                        <p class="text-muted small mb-0">No description was provided for this project.</p>
                    @endif
                </div>
            </div>

            <div class="card border-0 shadow-sm mb-4">
                <div class="card-body p-4">
                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                        <h2 class="h6 fw-semibold mb-0">Attachments</h2>
                        <span class="badge text-bg-light border fw-normal">{{ $attachments->count() }}</span>
                    </div>

                    @if ($attachments->isEmpty())
                        <p class="text-muted small mb-0">No images, videos or documents have been attached yet.</p>
                    @else
                        @include('partials.media-gallery', [
                            'attachments' => $attachments,
                            'modalId' => 'projectMediaModal',
                            'canDelete' => auth()->user()->hasPermission('projects.edit'),
                            'deleteUrl' => fn ($attachment) => route('projects.attachments.destroy', [$project, $attachment]),
                        ])
                    @endif

                    @if (auth()->user()->hasPermission('projects.edit'))
                        <form action="{{ route('projects.attachments.store', $project) }}" method="POST"
                              enctype="multipart/form-data" class="mt-3 border-top pt-3"
                              data-media-progress
                              data-compress-enabled="{{ config('media.enabled') ? '1' : '0' }}"
                              data-compress-min-bytes="{{ (int) config('media.min_size') }}">
                            @csrf
                            <label for="attachments-upload" class="form-label small">Add images, videos or PDFs</label>

                            @include('partials.file-upload', [
                                'inputId' => 'attachments-upload',
                                'inputName' => 'attachments[]',
                                'maxFiles' => 10,
                                'maxSizeMb' => 5,
                                'maxVideoSizeMb' => 50,
                                'hint' => 'Images or PDFs up to 5 MB, videos (MP4, WebM, OGG, MOV) up to 50 MB. Up to 10 files.',
                            ])

                            @error('attachments')
                                <div class="invalid-feedback d-block">{{ $message }}</div>
                            @enderror
                            @error('attachments.*')
                                <div class="invalid-feedback d-block">{{ $message }}</div>
                            @enderror

                            <button type="submit" class="btn btn-sm btn-primary mt-2">
                                <i class="bi bi-upload me-1"></i>Upload selected files
                            </button>
                        </form>
                    @endif
                </div>
            </div>

            <div class="card border-0 shadow-sm mb-4">
                <div class="card-body p-4">
                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                        <h2 class="h6 fw-semibold mb-0">Related problems</h2>
                        <span class="badge text-bg-light border fw-normal">{{ $problems->total() }}</span>
                    </div>

                    @if ($problems->isEmpty())
                        <p class="text-muted small mb-0">
                            No problems have been reported against this project yet.
                            @if (auth()->user()->hasPermission('problems.create'))
                                <a href="{{ route('problems.create', ['project' => $project->id]) }}">Add the first one</a>.
                            @endif
                        </p>
                    @else
                        <div class="d-flex flex-column gap-2">
                            @foreach ($problems as $problem)
                                <div class="d-flex flex-wrap align-items-center gap-2 list-row py-2">
                                    <div class="min-w-0 flex-grow-1">
                                        <a href="{{ route('problems.show', $problem) }}"
                                           class="fw-semibold text-body text-decoration-none d-block text-truncate">
                                            {{ $problem->title }}
                                        </a>
                                        <div class="meta">
                                            ID {{ $problem->id }}
                                            &middot; {{ $problem->user?->name ?? 'Unknown author' }}
                                            &middot; {{ $problem->created_at->format('M j, Y') }}
                                        </div>
                                    </div>

                                    @if (in_array($problem->id, $learnedIds, true))
                                        <span class="badge rounded-pill text-bg-success-subtle text-success border border-success-subtle fw-normal">
                                            <i class="bi bi-check2 me-1"></i>Learned
                                        </span>
                                    @endif

                                    <a href="{{ route('problems.show', $problem) }}" class="btn btn-sm btn-outline-secondary"
                                       title="View problem" aria-label="View {{ $problem->title }}">
                                        <i class="bi bi-eye"></i>
                                    </a>
                                </div>
                            @endforeach
                        </div>

                        @if ($problems->hasPages())
                            <div class="mt-3">{{ $problems->links() }}</div>
                        @endif
                    @endif
                </div>
            </div>

            <div class="card border-0 shadow-sm">
                <div class="card-body p-4">
                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                        <h2 class="h6 fw-semibold mb-0">Activity history</h2>
                        <span class="badge text-bg-light border fw-normal">{{ $activities->total() }}</span>
                    </div>

                    @if ($activities->isEmpty())
                        <p class="text-muted small mb-0">No activity has been recorded yet.</p>
                    @else
                        <div class="d-flex flex-column">
                            @foreach ($activities as $activity)
                                @php($meta = $activity->meta())
                                @php($changes = $activity->changes ?? [])

                                <div class="d-flex gap-3 list-row py-2">
                                    <span class="stat-icon flex-shrink-0 {{ $meta['class'] }}">
                                        <i class="bi {{ $meta['icon'] }}"></i>
                                    </span>

                                    <div class="min-w-0 flex-grow-1">
                                        <div class="small">
                                            <span class="fw-semibold">{{ $meta['label'] }}</span>
                                            <span class="text-muted">&middot; {{ $activity->description }}</span>
                                        </div>

                                        <div class="meta">
                                            <i class="bi bi-person me-1"></i>{{ $activity->user?->name ?? 'System' }}
                                            <span title="{{ $activity->created_at->format('M j, Y g:i A') }}">
                                                &middot; {{ $activity->created_at->diffForHumans() }}
                                            </span>
                                        </div>

                                        @if (! empty($changes))
                                            <div class="meta">
                                                @if (isset($changes['status']))
                                                    <i class="bi bi-arrow-repeat me-1"></i>
                                                    {{ $changes['status']['from'] ?? '—' }} &rarr; {{ $changes['status']['to'] ?? '—' }}
                                                @elseif (isset($changes['category']))
                                                    <i class="bi bi-tags me-1"></i>
                                                    {{ $changes['category']['from'] ?? 'none' }} &rarr; {{ $changes['category']['to'] ?? 'none' }}
                                                @elseif (isset($changes['fields']))
                                                    <i class="bi bi-list-check me-1"></i>
                                                    {{ implode(', ', (array) $changes['fields']) }}
                                                @elseif (isset($changes['from']) || isset($changes['to']))
                                                    {{ $changes['from'] ?? '—' }} &rarr; {{ $changes['to'] ?? '—' }}
                                                @elseif (isset($changes['attachment']))
                                                    <i class="bi bi-paperclip me-1"></i>{{ $changes['attachment'] }}
                                                @elseif (isset($changes['role']))
                                                    <i class="bi bi-diagram-3 me-1"></i>{{ $changes['role'] }}
                                                @endif
                                            </div>
                                        @endif
                                    </div>
                                </div>
                            @endforeach
                        </div>

                        @if ($activities->hasPages())
                            <div class="mt-3">{{ $activities->links() }}</div>
                        @endif
                    @endif
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="card border-0 shadow-sm">
                <div class="card-body p-4">
                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                        <h2 class="h6 fw-semibold mb-0">Team &amp; responsibilities</h2>
                        <span class="badge text-bg-light border fw-normal">{{ $members->flatten()->count() }}</span>
                    </div>

                    @if ($members->isEmpty())
                        <p class="text-muted small mb-0">
                            No members are assigned yet.
                            @unless ($canManageMembers)
                                A project manager can add members from this page.
                            @endunless
                        </p>
                    @else
                        @foreach ($members as $roleName => $group)
                            <div class="{{ $loop->first ? '' : 'mt-3' }}">
                                <div class="section-label mb-1">{{ $roleName }}</div>

                                @foreach ($group as $member)
                                    <div class="d-flex flex-wrap align-items-center gap-2 list-row py-2">
                                        <span class="avatar-circle avatar-sm">{{ $member->user?->initials() ?? '?' }}</span>

                                        <div class="min-w-0 flex-grow-1">
                                            <div class="fw-semibold small text-truncate">{{ $member->user?->name ?? 'Removed employee' }}</div>
                                            <div class="meta text-truncate">{{ $member->user?->email }}</div>
                                        </div>

                                        @if ($canManageMembers)
                                            <form action="{{ route('projects.members.update', [$project, $member]) }}"
                                                  method="POST" class="d-flex align-items-center gap-1">
                                                @csrf
                                                @method('PUT')
                                                <select name="project_role_id" class="form-select form-select-sm"
                                                        aria-label="Responsibility for {{ $member->user?->name }}"
                                                        style="max-width: 150px;">
                                                    @foreach ($project->roles as $roleOption)
                                                        <option value="{{ $roleOption->id }}" @selected($member->project_role_id === $roleOption->id)>
                                                            {{ $roleOption->name }}
                                                        </option>
                                                    @endforeach
                                                </select>
                                                <button type="submit" class="btn btn-sm btn-outline-primary" title="Update responsibility">
                                                    <i class="bi bi-check2"></i>
                                                </button>
                                            </form>

                                            <form action="{{ route('projects.members.destroy', [$project, $member]) }}"
                                                  method="POST"
                                                  onsubmit="return confirm('Remove this member from the project?');">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn btn-sm btn-outline-danger" title="Remove member">
                                                    <i class="bi bi-person-dash"></i>
                                                </button>
                                            </form>
                                        @endif
                                    </div>
                                @endforeach
                            </div>
                        @endforeach
                    @endif

                    @if ($canManageMembers)
                        <div class="border-top mt-3 pt-3">
                            <h3 class="section-label mb-2">Assign a member</h3>

                            <form action="{{ route('projects.members.store', $project) }}" method="POST" class="vstack gap-2">
                                @csrf
                                <select name="user_id" class="form-select form-select-sm @error('user_id') is-invalid @enderror" required>
                                    <option value="">Choose an employee</option>
                                    @foreach ($employees as $employee)
                                        <option value="{{ $employee->id }}" @selected((string) old('user_id') === (string) $employee->id)>
                                            {{ $employee->name }}
                                        </option>
                                    @endforeach
                                </select>
                                @error('user_id')
                                    <div class="invalid-feedback d-block">{{ $message }}</div>
                                @enderror

                                <select name="project_role_id" class="form-select form-select-sm">
                                    <option value="">Choose an existing role</option>
                                    @foreach ($project->roles as $roleOption)
                                        <option value="{{ $roleOption->id }}" @selected((string) old('project_role_id') === (string) $roleOption->id)>
                                            {{ $roleOption->name }}
                                        </option>
                                    @endforeach
                                </select>

                                <input type="text" name="role_name" value="{{ old('role_name') }}"
                                       class="form-control form-control-sm"
                                       placeholder="or name a new project role" maxlength="60">

                                @error('project_role_id')
                                    <div class="text-danger small">{{ $message }}</div>
                                @enderror

                                <button type="submit" class="btn btn-sm btn-primary">
                                    <i class="bi bi-person-plus me-1"></i>Assign member
                                </button>
                            </form>

                            <div class="border-top mt-3 pt-3">
                                <h3 class="section-label mb-2">Project roles</h3>

                                <div class="vstack gap-2">
                                    @foreach ($project->roles as $roleOption)
                                        <div class="d-flex align-items-center gap-1">
                                            <form action="{{ route('projects.roles.update', [$project, $roleOption]) }}"
                                                  method="POST" class="d-flex align-items-center gap-1 flex-grow-1">
                                                @csrf
                                                @method('PUT')
                                                <input type="text" name="name" value="{{ $roleOption->name }}"
                                                       class="form-control form-control-sm" maxlength="60"
                                                       aria-label="Rename {{ $roleOption->name }}">
                                                <button type="submit" class="btn btn-sm btn-outline-primary" title="Rename role">
                                                    <i class="bi bi-check2"></i>
                                                </button>
                                            </form>

                                            <span class="badge text-bg-light border fw-normal" title="Members holding this role">
                                                {{ $roleOption->members_count }}
                                            </span>

                                            <form action="{{ route('projects.roles.destroy', [$project, $roleOption]) }}"
                                                  method="POST" onsubmit="return confirm('Delete this project role?');">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn btn-sm btn-outline-danger"
                                                        title="{{ $roleOption->members_count > 0 ? 'Reassign the members first' : 'Delete role' }}"
                                                        @disabled($roleOption->members_count > 0)>
                                                    <i class="bi bi-trash3"></i>
                                                </button>
                                            </form>
                                        </div>
                                    @endforeach
                                </div>

                                <form action="{{ route('projects.roles.store', $project) }}" method="POST" class="d-flex gap-1 mt-2">
                                    @csrf
                                    <input type="text" name="name" class="form-control form-control-sm"
                                           placeholder="New role name" maxlength="60" required>
                                    <button type="submit" class="btn btn-sm btn-light border">Add</button>
                                </form>
                                @error('name')
                                    <div class="text-danger small mt-1">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
@endsection
