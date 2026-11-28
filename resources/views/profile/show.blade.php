@extends('layouts.app')

@section('title', 'My Profile')

@section('content')
    @include('partials.profile-header', [
        'user' => $user,
        'editUrl' => route('profile.edit'),
        'editLabel' => 'Edit profile',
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
                        <span class="section-label">Solved progress</span>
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
                        <span class="section-label">Problems I submitted</span>
                        <span class="stat-icon"><i class="bi bi-send" aria-hidden="true"></i></span>
                    </div>
                    <div class="stat-value">{{ $submitted->total() }}</div>
                    <div class="text-muted small">recorded by me</div>
                </div>
            </div>
        </div>
    </div>

    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <h2 class="h6 fw-semibold mb-0">Learned problems</h2>
        <span class="text-muted small">{{ $learned->total() }} {{ Str::plural('record', $learned->total()) }}</span>
    </div>

    @include('partials.learned-table', [
        'learned' => $learned,
        'canRemove' => true,
        'emptyMessage' => 'You have not added any problems to your learned list yet.',
    ])

    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3 mt-4">
        <h2 class="h6 fw-semibold mb-0">Problems I submitted</h2>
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
                                    <i class="bi bi-journal-plus fs-1 d-block mb-2 text-secondary"></i>
                                    You have not submitted any problems yet.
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
@endsection
