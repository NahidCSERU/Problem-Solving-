@extends('layouts.app')

@section('title', 'New Project')

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <div>
            <h1 class="h3 fw-semibold mb-1">Create a project</h1>
            <p class="text-muted mb-0">Set up the project, its category, schedule, files and first team.</p>
        </div>

        <a href="{{ route('projects.index') }}" class="btn btn-light border">
            <i class="bi bi-arrow-left me-1"></i>Back to projects
        </a>
    </div>

    <div class="card border-0 shadow-sm">
        <div class="card-body p-4 p-lg-5">
            <form action="{{ route('projects.store') }}" method="POST" enctype="multipart/form-data" novalidate
                  data-media-progress
                  data-compress-enabled="{{ config('media.enabled') ? '1' : '0' }}"
                  data-compress-min-bytes="{{ (int) config('media.min_size') }}">
                @include('projects._form')
            </form>
        </div>
    </div>
@endsection
