@extends('layouts.app')

@section('title', 'Permissions')

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <div>
            <h1 class="h3 fw-semibold mb-1">Permissions</h1>
            <p class="text-muted mb-0">The individual capabilities that roles and employees can be granted.</p>
        </div>

        <a href="{{ route('admin.permissions.create') }}" class="btn btn-primary">
            <i class="bi bi-plus-lg me-1"></i>Add permission
        </a>
    </div>

    <div class="card border-0 shadow-sm">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th scope="col" class="ps-2">Permission</th>
                        <th scope="col" class="d-none d-md-table-cell col-date">Group</th>
                        <th scope="col" class="text-center col-date">Roles</th>
                        <th scope="col" class="text-end pe-2 col-actions">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($permissions as $permission)
                        <tr>
                            <td class="ps-2">
                                <div class="fw-semibold">{{ $permission->label }}</div>
                                <div class="text-muted small font-monospace">{{ $permission->name }}</div>
                                <div class="d-md-none text-muted problem-dates mt-1">
                                    {{ $permission->group ?: 'General' }} &middot; {{ $permission->roles_count }} {{ Str::plural('role', $permission->roles_count) }}
                                </div>
                            </td>

                            <td class="d-none d-md-table-cell text-muted small">
                                {{ $permission->group ?: 'General' }}
                            </td>

                            <td class="text-center text-muted small">{{ $permission->roles_count }}</td>

                            <td class="text-end pe-2">
                                <div class="d-inline-flex align-items-center action-group">
                                    <a href="{{ route('admin.permissions.edit', $permission) }}" class="btn btn-sm btn-outline-primary"
                                       title="Edit permission" aria-label="Edit {{ $permission->label }}">
                                        <i class="bi bi-pencil-square"></i>
                                    </a>

                                    @unless ($permission->isCore())
                                        <form action="{{ route('admin.permissions.destroy', $permission) }}" method="POST" class="d-inline"
                                              onsubmit="return confirm('Delete this permission? It will be removed from every role.');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-sm btn-outline-danger"
                                                    title="Delete permission" aria-label="Delete {{ $permission->label }}">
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
                                    <i class="bi bi-key fs-1 d-block mb-2 text-secondary"></i>
                                    No permissions have been created yet.
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <p class="text-muted small mt-3 mb-0">
        Core permissions used by the application cannot be deleted, only assigned.
    </p>
@endsection
