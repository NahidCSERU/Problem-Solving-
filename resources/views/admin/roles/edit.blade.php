@extends('layouts.app')

@section('title', 'Edit Role')

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <div>
            <h1 class="h3 fw-semibold mb-1">Edit {{ $role->label }}</h1>
            <p class="text-muted mb-0">Changes apply to every employee holding this role.</p>
        </div>

        <a href="{{ route('admin.roles.index') }}" class="btn btn-light border">
            <i class="bi bi-arrow-left me-1"></i>Back to roles
        </a>
    </div>

    <div class="card border-0 shadow-sm">
        <div class="card-body p-4 p-lg-5">
            <form action="{{ route('admin.roles.update', $role) }}" method="POST" novalidate>
                @include('admin.roles._form', ['role' => $role])
            </form>
        </div>
    </div>
@endsection
