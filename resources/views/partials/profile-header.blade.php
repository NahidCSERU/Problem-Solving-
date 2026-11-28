@php
    $roleLabels = $user->roles->pluck('label');
@endphp

<div class="card profile-hero border-0 shadow-sm mb-4">
    <div class="card-body p-4">
        <div class="d-flex flex-column flex-sm-row align-items-sm-center gap-3">
            <span class="avatar-circle avatar-lg">{{ $user->initials() }}</span>

            <div class="min-w-0 flex-grow-1">
                <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
                    <h1 class="h4 fw-semibold mb-0">{{ $user->name }}</h1>

                    @forelse ($roleLabels as $label)
                        <span class="badge rounded-pill text-bg-light border fw-normal">{{ $label }}</span>
                    @empty
                        <span class="badge rounded-pill text-bg-light border fw-normal">No role</span>
                    @endforelse

                    @unless ($user->is_active)
                        <span class="badge rounded-pill text-bg-warning fw-normal">Deactivated</span>
                    @endunless
                </div>

                <div class="meta d-flex flex-wrap align-items-center gap-3">
                    <span class="text-truncate"><i class="bi bi-envelope me-1"></i>{{ $user->email }}</span>

                    @if ($user->employee_code)
                        <span><i class="bi bi-hash me-1"></i>{{ $user->employee_code }}</span>
                    @endif

                    @if ($user->designation)
                        <span><i class="bi bi-briefcase me-1"></i>{{ $user->designation }}</span>
                    @endif

                    @if ($user->department)
                        <span><i class="bi bi-building me-1"></i>{{ $user->department }}</span>
                    @endif

                    @if ($user->phone)
                        <span><i class="bi bi-telephone me-1"></i>{{ $user->phone }}</span>
                    @endif

                    <span><i class="bi bi-calendar3 me-1"></i>Joined {{ $user->created_at->format('M j, Y') }}</span>

                    @if ($user->last_login_at)
                        <span><i class="bi bi-clock-history me-1"></i>Last login {{ $user->last_login_at->format('M j, Y g:i A') }}</span>
                    @endif
                </div>

                @if ($user->bio)
                    <p class="text-muted small mb-0 mt-2">{{ $user->bio }}</p>
                @endif
            </div>

            <div class="d-flex flex-wrap gap-2 flex-shrink-0">
                @isset($backUrl)
                    <a href="{{ $backUrl }}" class="btn btn-sm btn-light border">
                        <i class="bi bi-arrow-left me-1"></i>{{ $backLabel ?? 'Back' }}
                    </a>
                @endisset

                @isset($editUrl)
                    <a href="{{ $editUrl }}" class="btn btn-sm btn-outline-primary">
                        <i class="bi bi-pencil-square me-1"></i>{{ $editLabel ?? 'Edit' }}
                    </a>
                @endisset
            </div>
        </div>
    </div>
</div>
