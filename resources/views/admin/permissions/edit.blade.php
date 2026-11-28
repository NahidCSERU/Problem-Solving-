@extends('layouts.app')

@section('title', 'Edit Permission')

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <div>
            <h1 class="h3 fw-semibold mb-1">Edit permission</h1>
            <p class="text-muted mb-0">Renaming changes the key used in permission checks.</p>
        </div>

        <a href="{{ route('admin.permissions.index') }}" class="btn btn-light border">
            <i class="bi bi-arrow-left me-1"></i>Back to permissions
        </a>
    </div>

    <div class="card border-0 shadow-sm">
        <div class="card-body p-4 p-lg-5">
            <form action="{{ route('admin.permissions.update', $permission) }}" method="POST" novalidate>
                @include('admin.permissions._form', ['permission' => $permission])
            </form>
        </div>
    </div>
@endsection
