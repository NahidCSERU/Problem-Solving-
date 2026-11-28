@extends('layouts.app')

@section('title', 'Edit Employee')

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <div>
            <h1 class="h3 fw-semibold mb-1">Edit {{ $user->name }}</h1>
            <p class="text-muted mb-0">Update the account details, roles and permissions.</p>
        </div>

        <a href="{{ route('admin.users.show', $user) }}" class="btn btn-light border">
            <i class="bi bi-arrow-left me-1"></i>Back to profile
        </a>
    </div>

    <div class="card border-0 shadow-sm">
        <div class="card-body p-4 p-lg-5">
            <form action="{{ route('admin.users.update', $user) }}" method="POST" novalidate>
                @include('admin.users._form', ['user' => $user])
            </form>
        </div>
    </div>
@endsection
