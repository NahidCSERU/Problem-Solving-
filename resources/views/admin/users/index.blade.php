@extends('layouts.app')

@section('title', 'Employees')

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <div class="d-flex align-items-center gap-3">
            <span class="page-title-icon page-title-icon--info" aria-hidden="true"><i class="bi bi-people"></i></span>
            <div>
                <h1 class="h3 fw-semibold mb-1">Employees</h1>
                <p class="text-muted mb-0">Every account, its roles and learning progress.</p>
            </div>
        </div>

        @if (auth()->user()->hasPermission('users.manage'))
            <a href="{{ route('admin.users.create') }}" class="btn btn-primary">
                <i class="bi bi-person-plus me-1"></i>Add employee
            </a>
        @endif
    </div>

    <div class="card border-0 shadow-sm mb-3">
        <div class="card-body p-3">
            <form method="GET" action="{{ route('admin.users.index') }}" class="row g-2 align-items-center">
                <div class="col-12 col-md-5">
                    <div class="input-group input-group-sm">
                        <span class="input-group-text bg-white text-muted"><i class="bi bi-search"></i></span>
                        <input type="search" name="search" value="{{ $search }}" class="form-control"
                               placeholder="Search name, email or employee code" aria-label="Search employees">
                    </div>
                </div>

                <div class="col-8 col-md-4">
                    <select name="role" class="form-select form-select-sm" aria-label="Filter by role">
                        <option value="">All roles</option>
                        @foreach ($roles as $roleOption)
                            <option value="{{ $roleOption->name }}" @selected($role === $roleOption->name)>
                                {{ $roleOption->label }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="col-4 col-md-3 d-flex gap-2">
                    <button type="submit" class="btn btn-sm btn-secondary flex-grow-1">Filter</button>
                    @if ($search !== '' || $role !== '')
                        <a href="{{ route('admin.users.index') }}" class="btn btn-sm btn-light border">Reset</a>
                    @endif
                </div>
            </form>
        </div>
    </div>

    <div class="card border-0 shadow-sm">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th scope="col" class="ps-2">Employee</th>
                        <th scope="col" class="d-none d-md-table-cell col-progress">Progress</th>
                        <th scope="col" class="d-none d-md-table-cell col-status">Status</th>
                        <th scope="col" class="text-end pe-2 col-actions">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($users as $employee)
                        @php($percent = $totalProblems > 0 ? (int) round($employee->learned_problems_count / $totalProblems * 100) : 0)
                        <tr>
                            <td class="ps-2">
                                <div class="d-flex align-items-center gap-3">
                                    <span class="avatar-circle">{{ $employee->initials() }}</span>

                                    <div class="min-w-0">
                                        <a href="{{ route('admin.users.show', $employee) }}"
                                           class="fw-semibold text-body text-decoration-none d-block text-truncate">
                                            {{ $employee->name }}
                                        </a>
                                        <div class="text-muted small text-truncate">{{ $employee->email }}</div>

                                        <div class="d-flex flex-wrap align-items-center gap-1 mt-1">
                                            @forelse ($employee->roles as $employeeRole)
                                                <span class="badge rounded-pill text-bg-light border fw-normal">{{ $employeeRole->label }}</span>
                                            @empty
                                                <span class="badge rounded-pill text-bg-light border fw-normal text-muted">No role</span>
                                            @endforelse
                                        </div>

                                        <div class="d-md-none mt-1">
                                            <div class="text-muted problem-dates">
                                                {{ $employee->learned_problems_count }} learned &middot; {{ $percent }}%
                                            </div>
                                            <div style="max-width: 160px;">
                                                @include('partials.progress', ['percent' => $percent])
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </td>

                            <td class="d-none d-md-table-cell">
                                <div class="small text-muted mb-1">
                                    {{ $employee->learned_problems_count }} / {{ $totalProblems }} &middot; {{ $percent }}%
                                </div>
                                @include('partials.progress', ['percent' => $percent])
                            </td>

                            <td class="d-none d-md-table-cell">
                                @if ($employee->is_active)
                                    <span class="badge rounded-pill text-bg-success-subtle text-success border border-success-subtle fw-normal">
                                        Active
                                    </span>
                                @else
                                    <span class="badge rounded-pill text-bg-warning-subtle text-warning-emphasis border border-warning-subtle fw-normal">
                                        Deactivated
                                    </span>
                                @endif
                            </td>

                            <td class="text-end pe-2">
                                <div class="d-inline-flex align-items-center action-group">
                                    <a href="{{ route('admin.users.show', $employee) }}" class="btn btn-sm btn-outline-secondary"
                                       title="View profile" aria-label="View {{ $employee->name }}">
                                        <i class="bi bi-eye"></i>
                                    </a>

                                    @if (auth()->user()->hasPermission('users.manage'))
                                        <a href="{{ route('admin.users.edit', $employee) }}" class="btn btn-sm btn-outline-primary"
                                           title="Edit employee" aria-label="Edit {{ $employee->name }}">
                                            <i class="bi bi-pencil-square"></i>
                                        </a>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="text-center py-5">
                                <div class="text-muted">
                                    <i class="bi bi-people fs-1 d-block mb-2 text-secondary"></i>
                                    @if ($search !== '' || $role !== '')
                                        No employees match the current filters.
                                    @else
                                        No employee accounts yet.
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mt-3">
        <div class="text-muted small">
            @if ($users->total() > 0)
                Showing {{ $users->firstItem() }}&ndash;{{ $users->lastItem() }} of {{ $users->total() }}
            @else
                No employees
            @endif
        </div>

        @if ($users->hasPages())
            <div>{{ $users->links() }}</div>
        @endif
    </div>
@endsection
