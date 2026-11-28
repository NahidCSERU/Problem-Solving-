@extends('layouts.app')

@section('title', 'Add Role')

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <div>
            <h1 class="h3 fw-semibold mb-1">Add a role</h1>
            <p class="text-muted mb-0">Name the role and select the permissions it grants.</p>
        </div>

        <a href="{{ route('admin.roles.index') }}" class="btn btn-light border">
            <i class="bi bi-arrow-left me-1"></i>Back to roles
        </a>
    </div>

    <div class="card border-0 shadow-sm">
        <div class="card-body p-4 p-lg-5">
            <form action="{{ route('admin.roles.store') }}" method="POST" novalidate>
                @include('admin.roles._form', ['role' => null])
            </form>
        </div>
    </div>
@endsection
