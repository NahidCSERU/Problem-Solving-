@extends('layouts.app')

@section('title', 'Edit '.$category->name)

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <div>
            <h1 class="h3 fw-semibold mb-1">Edit category</h1>
            <p class="text-muted mb-0">Rename {{ $category->name }} or change its availability.</p>
        </div>

        <a href="{{ route('admin.project-categories.index') }}" class="btn btn-light border">
            <i class="bi bi-arrow-left me-1"></i>Back to categories
        </a>
    </div>

    <div class="card border-0 shadow-sm">
        <div class="card-body p-4 p-lg-5">
            <form action="{{ route('admin.project-categories.update', $category) }}" method="POST" novalidate>
                @include('admin.project-categories._form', ['category' => $category])
            </form>
        </div>
    </div>
@endsection
