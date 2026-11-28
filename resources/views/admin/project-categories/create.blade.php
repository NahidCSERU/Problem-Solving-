@extends('layouts.app')

@section('title', 'New Category')

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <div>
            <h1 class="h3 fw-semibold mb-1">Add a category</h1>
            <p class="text-muted mb-0">Group projects by the kind of work they contain.</p>
        </div>

        <a href="{{ route('admin.project-categories.index') }}" class="btn btn-light border">
            <i class="bi bi-arrow-left me-1"></i>Back to categories
        </a>
    </div>

    <div class="card border-0 shadow-sm">
        <div class="card-body p-4 p-lg-5">
            <form action="{{ route('admin.project-categories.store') }}" method="POST" novalidate>
                @include('admin.project-categories._form')
            </form>
        </div>
    </div>
@endsection
