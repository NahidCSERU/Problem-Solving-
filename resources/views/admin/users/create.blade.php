@extends('layouts.app')

@section('title', 'Add Employee')

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <div>
            <h1 class="h3 fw-semibold mb-1">Add an employee</h1>
            <p class="text-muted mb-0">Create the office account and decide what it can do.</p>
        </div>

        <a href="{{ route('admin.users.index') }}" class="btn btn-light border">
            <i class="bi bi-arrow-left me-1"></i>Back to employees
        </a>
    </div>

    <div class="card border-0 shadow-sm">
        <div class="card-body p-4 p-lg-5">
            <form action="{{ route('admin.users.store') }}" method="POST" novalidate>
                @include('admin.users._form', ['user' => null])
            </form>
        </div>
    </div>
@endsection
