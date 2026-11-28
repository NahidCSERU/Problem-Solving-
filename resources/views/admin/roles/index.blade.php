@extends('layouts.app')

@section('title', 'Roles')

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <div>
            <h1 class="h3 fw-semibold mb-1">Roles</h1>
            <p class="text-muted mb-0">Group permissions into roles and assign them to employees.</p>
        </div>

        <a href="{{ route('admin.roles.create') }}" class="btn btn-primary">
            <i class="bi bi-plus-lg me-1"></i>Add role
        </a>
    </div>

    <div class="card border-0 shadow-sm">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th scope="col" class="ps-2">Role</th>
                        <th scope="col" class="d-none d-md-table-cell col-date text-center">Permissions</th>
                        <th scope="col" class="text-center col-date">Employees</th>
                        <th scope="col" class="text-end pe-2 col-actions">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($roles as $role)
                        <tr>
                            <td class="ps-2">
                                <div class="d-flex flex-wrap align-items-center gap-2">
                                    <span class="fw-semibold">{{ $role->label }}</span>
                                    <span class="badge rounded-pill text-bg-light border fw-normal font-monospace">{{ $role->name }}</span>
                                    @if ($role->is_system)
                                        <span class="badge rounded-pill text-bg-secondary-subtle text-secondary-emphasis border fw-normal">Built-in</span>
                                    @endif
                                </div>
                                @if ($role->description)
                                    <div class="text-muted small">{{ $role->description }}</div>
                                @endif
                                <div class="d-md-none text-muted problem-dates mt-1">
                                    {{ $role->permissions_count }} {{ Str::plural('permission', $role->permissions_count) }}
                                </div>
                            </td>

                            <td class="d-none d-md-table-cell text-center text-muted small">
                                {{ $role->permissions_count }}
                            </td>

                            <td class="text-center text-muted small">{{ $role->users_count }}</td>

                            <td class="text-end pe-2">
                                <div class="d-inline-flex align-items-center action-group">
                                    <a href="{{ route('admin.roles.edit', $role) }}" class="btn btn-sm btn-outline-primary"
                                       title="Edit role" aria-label="Edit {{ $role->label }}">
                                        <i class="bi bi-pencil-square"></i>
                                    </a>

                                    @unless ($role->is_system)
                                        <form action="{{ route('admin.roles.destroy', $role) }}" method="POST" class="d-inline"
                                              onsubmit="return confirm('Delete this role? Employees must not be assigned to it.');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-sm btn-outline-danger"
                                                    title="Delete role" aria-label="Delete {{ $role->label }}">
                                                <i class="bi bi-trash3"></i>
                                            </button>
                                        </form>
                                    @endunless
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="text-center py-5">
                                <div class="text-muted">
                                    <i class="bi bi-shield fs-1 d-block mb-2 text-secondary"></i>
                                    No roles have been created yet.
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <p class="text-muted small mt-3 mb-0">
        Built-in roles cannot be deleted. Reassign the employees holding a role before deleting it.
    </p>
@endsection
