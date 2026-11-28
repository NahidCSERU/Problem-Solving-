@extends('layouts.app')

@section('title', 'Project Categories')

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <div>
            <h1 class="h3 fw-semibold mb-1">Project categories</h1>
            <p class="text-muted mb-0">Only active categories can be chosen when a project is created.</p>
        </div>

        <div class="d-flex flex-wrap gap-2">
            <a href="{{ route('projects.index') }}" class="btn btn-light border">
                <i class="bi bi-kanban me-1"></i>Projects
            </a>
            <a href="{{ route('admin.project-categories.create') }}" class="btn btn-primary">
                <i class="bi bi-plus-lg me-1"></i>Add category
            </a>
        </div>
    </div>

    <div class="card border-0 shadow-sm">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th scope="col" class="ps-2">Category</th>
                        <th scope="col" class="d-none d-md-table-cell col-progress">Projects</th>
                        <th scope="col" class="col-status">Status</th>
                        <th scope="col" class="text-end pe-2 col-actions">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($categories as $category)
                        <tr>
                            <td class="ps-2">
                                <div class="fw-semibold">{{ $category->name }}</div>
                                @if ($category->description)
                                    <div class="text-muted small text-truncate problem-snippet">{{ $category->description }}</div>
                                @endif
                            </td>

                            <td class="d-none d-md-table-cell text-muted small">
                                {{ $category->projects_count }} {{ Str::plural('project', $category->projects_count) }}
                            </td>

                            <td>
                                @if ($category->is_active)
                                    <span class="badge rounded-pill text-bg-success-subtle text-success border border-success-subtle fw-normal">
                                        Active
                                    </span>
                                @else
                                    <span class="badge rounded-pill text-bg-warning-subtle text-warning-emphasis border border-warning-subtle fw-normal">
                                        Inactive
                                    </span>
                                @endif
                            </td>

                            <td class="text-end pe-2">
                                <div class="d-inline-flex align-items-center action-group">
                                    <a href="{{ route('admin.project-categories.edit', $category) }}"
                                       class="btn btn-sm btn-outline-primary" title="Edit category"
                                       aria-label="Edit {{ $category->name }}">
                                        <i class="bi bi-pencil-square"></i>
                                    </a>

                                    <form action="{{ route('admin.project-categories.destroy', $category) }}" method="POST"
                                          class="d-inline"
                                          onsubmit="return confirm('Delete the category {{ $category->name }}?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-outline-danger"
                                                title="{{ $category->projects_count > 0 ? 'Move its projects first' : 'Delete category' }}"
                                                aria-label="Delete {{ $category->name }}">
                                            <i class="bi bi-trash3"></i>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="text-center py-5">
                                <div class="text-muted mb-3">
                                    <i class="bi bi-tags fs-1 d-block mb-2 text-secondary"></i>
                                    No project categories yet.
                                </div>
                                <a href="{{ route('admin.project-categories.create') }}" class="btn btn-sm btn-primary">
                                    <i class="bi bi-plus-lg me-1"></i>Add the first category
                                </a>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mt-3">
        <div class="text-muted small">
            @if ($categories->total() > 0)
                Showing {{ $categories->firstItem() }}&ndash;{{ $categories->lastItem() }} of {{ $categories->total() }}
            @else
                No categories
            @endif
        </div>

        @if ($categories->hasPages())
            <div>{{ $categories->links() }}</div>
        @endif
    </div>
@endsection
