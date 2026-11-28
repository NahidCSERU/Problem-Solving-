@extends('layouts.app')

@section('title', 'Edit '.$project->name)

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <div>
            <h1 class="h3 fw-semibold mb-1">Edit project</h1>
            <p class="text-muted mb-0">Update the details, schedule or files of {{ $project->name }}.</p>
        </div>

        <a href="{{ route('projects.show', $project) }}" class="btn btn-light border">
            <i class="bi bi-arrow-left me-1"></i>Back to project
        </a>
    </div>

    <div class="card border-0 shadow-sm">
        <div class="card-body p-4 p-lg-5">
            <form action="{{ route('projects.update', $project) }}" method="POST" enctype="multipart/form-data" novalidate
                  data-media-progress
                  data-compress-enabled="{{ config('media.enabled') ? '1' : '0' }}"
                  data-compress-min-bytes="{{ (int) config('media.min_size') }}">
                @include('projects._form', ['project' => $project])
            </form>
        </div>
    </div>
@endsection
