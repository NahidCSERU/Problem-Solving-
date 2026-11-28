@php
    $editing = isset($problem) && $problem->exists;
    $descriptionMedia = $editing ? $problem->attachments->where('section', 'description') : collect();
    $solutionMedia = $editing ? $problem->attachments->where('section', 'solution') : collect();
@endphp

@csrf
@if ($editing)
    @method('PUT')
@endif

<div class="mb-3">
    <label for="title" class="form-label">Problem title <span class="text-danger">*</span></label>
    <input type="text"
           id="title"
           name="title"
           value="{{ old('title', $problem->title ?? '') }}"
           class="form-control @error('title') is-invalid @enderror"
           placeholder="Enter problem name"
           maxlength="255"
           required>
    @error('title')
        <div class="invalid-feedback">{{ $message }}</div>
    @enderror
</div>

@if (isset($projects) && $projects->isNotEmpty())
    <div class="mb-3">
        <label for="project_id" class="form-label">Related project</label>
        <select id="project_id" name="project_id" class="form-select @error('project_id') is-invalid @enderror">
            <option value="">Not linked to a project</option>
            @foreach ($projects as $projectOption)
                <option value="{{ $projectOption->id }}"
                    @selected((string) old('project_id', $problem->project_id ?? request('project')) === (string) $projectOption->id)>
                    {{ $projectOption->name }}
                </option>
            @endforeach
        </select>
        <div class="form-text">Optional. Link the problem to a project you belong to.</div>
        @error('project_id')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>
@endif

<div class="mb-3">
    <label for="image" class="form-label">
        Problem cover image
        @unless ($editing)
            <span class="text-danger">*</span>
        @endunless
    </label>

    @if ($editing && $problem->image_path)
        <div class="d-flex align-items-center gap-3 mb-2">
            <img src="{{ asset('storage/' . $problem->image_path) }}"
                 alt="Current image for {{ $problem->title }}"
                 class="thumb-lg">
            <span class="text-muted small">Current image. Upload a new file to replace it.</span>
        </div>
    @endif

    <input type="file"
           id="image"
           name="image"
           accept=".jpg,.jpeg,.png,.webp"
           class="form-control @error('image') is-invalid @enderror"
           @unless ($editing) required @endunless>
    <div class="form-text">JPG, JPEG, PNG or WebP. Maximum file size 2 MB.</div>
    @error('image')
        <div class="invalid-feedback d-block">{{ $message }}</div>
    @enderror
</div>

<div class="mb-3">
    <label for="description" class="form-label">Problem description <span class="text-danger">*</span></label>
    <textarea id="description"
              name="description"
              rows="8"
              class="form-control rich-input @error('description') is-invalid @enderror"
              placeholder="Enter problem description">{{ old('description', $problem->description ?? '') }}</textarea>
    @error('description')
        <div class="invalid-feedback d-block">{{ $message }}</div>
    @enderror
</div>

<div class="mb-4">
    <label for="description_media" class="form-label">Description images &amp; videos</label>

    @include('partials.file-upload', [
        'inputId' => 'description_media',
        'inputName' => 'description_media[]',
        'maxFiles' => 5,
        'maxSizeMb' => 5,
        'maxVideoSizeMb' => 50,
        'allowPdf' => false,
        'allowVideo' => true,
        'hint' => 'Images (JPG, PNG, WebP, GIF) up to 5 MB or videos (MP4, WebM, OGG, MOV) up to 50 MB. Up to 5 files.',
    ])

    @error('description_media')
        <div class="invalid-feedback d-block">{{ $message }}</div>
    @enderror
    @error('description_media.*')
        <div class="invalid-feedback d-block">{{ $message }}</div>
    @enderror

    @if ($descriptionMedia->isNotEmpty())
        <div class="mt-3">
            <span class="section-label d-block mb-2">Current description media</span>

            <div class="upload-preview">
                @foreach ($descriptionMedia as $attachment)
                    <div class="upload-item">
                        <div class="upload-item-thumb">
                            @if ($attachment->isImage())
                                <img src="{{ asset('storage/'.$attachment->path) }}"
                                     alt="{{ $attachment->original_name }}" loading="lazy">
                            @else
                                <i class="bi {{ $attachment->icon() }} fs-3 text-secondary" aria-hidden="true"></i>
                            @endif
                        </div>

                        <div class="upload-item-body">
                            <div class="upload-item-name" title="{{ $attachment->original_name }}">
                                {{ $attachment->original_name }}
                            </div>
                            <div class="upload-item-size">{{ $attachment->humanSize() }}</div>
                        </div>
                    </div>
                @endforeach
            </div>

            <div class="form-text">Remove media from the problem page.</div>
        </div>
    @endif
</div>

<div class="mb-3">
    <label for="solution" class="form-label">Solution description <span class="text-danger">*</span></label>
    <textarea id="solution"
              name="solution"
              rows="8"
              class="form-control rich-input @error('solution') is-invalid @enderror"
              placeholder="Enter solution to the problem">{{ old('solution', $problem->solution ?? '') }}</textarea>
    @error('solution')
        <div class="invalid-feedback d-block">{{ $message }}</div>
    @enderror
</div>

<div class="mb-4">
    <label for="solution_media" class="form-label">Solution images &amp; videos</label>

    @include('partials.file-upload', [
        'inputId' => 'solution_media',
        'inputName' => 'solution_media[]',
        'maxFiles' => 5,
        'maxSizeMb' => 5,
        'maxVideoSizeMb' => 50,
        'allowPdf' => false,
        'allowVideo' => true,
        'hint' => 'Images (JPG, PNG, WebP, GIF) up to 5 MB or videos (MP4, WebM, OGG, MOV) up to 50 MB. Up to 5 files.',
    ])

    @error('solution_media')
        <div class="invalid-feedback d-block">{{ $message }}</div>
    @enderror
    @error('solution_media.*')
        <div class="invalid-feedback d-block">{{ $message }}</div>
    @enderror

    @if ($solutionMedia->isNotEmpty())
        <div class="mt-3">
            <span class="section-label d-block mb-2">Current solution media</span>

            <div class="upload-preview">
                @foreach ($solutionMedia as $attachment)
                    <div class="upload-item">
                        <div class="upload-item-thumb">
                            @if ($attachment->isImage())
                                <img src="{{ asset('storage/'.$attachment->path) }}"
                                     alt="{{ $attachment->original_name }}" loading="lazy">
                            @else
                                <i class="bi {{ $attachment->icon() }} fs-3 text-secondary" aria-hidden="true"></i>
                            @endif
                        </div>

                        <div class="upload-item-body">
                            <div class="upload-item-name" title="{{ $attachment->original_name }}">
                                {{ $attachment->original_name }}
                            </div>
                            <div class="upload-item-size">{{ $attachment->humanSize() }}</div>
                        </div>
                    </div>
                @endforeach
            </div>

            <div class="form-text">Remove media from the problem page.</div>
        </div>
    @endif
</div>

<div class="d-flex flex-wrap gap-2">
    <button type="submit" class="btn btn-primary">
        <i class="bi bi-check2 me-1"></i>{{ $editing ? 'Save changes' : 'Create record' }}
    </button>
    <a href="{{ route('problems.index') }}" class="btn btn-light border">Cancel</a>
</div>

@push('styles')
    <link href="https://cdn.jsdelivr.net/npm/quill@2.0.3/dist/quill.snow.css" rel="stylesheet">
@endpush

@push('scripts')
    <script src="https://cdn.jsdelivr.net/npm/quill@2.0.3/dist/quill.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            document.querySelectorAll('textarea.rich-input').forEach(function (textarea) {
                var editorElement = document.createElement('div');
                editorElement.className = 'rich-editor';
                textarea.insertAdjacentElement('afterend', editorElement);

                var quill = new Quill(editorElement, {
                    theme: 'snow',
                    placeholder: textarea.getAttribute('placeholder') || '',
                    modules: {
                        toolbar: [
                            ['bold', 'italic', 'underline'],
                            [{ header: [2, 3, false] }],
                            [{ list: 'ordered' }, { list: 'bullet' }],
                            ['blockquote', 'link'],
                            ['clean']
                        ]
                    }
                });

                if (textarea.value.trim() !== '') {
                    quill.clipboard.dangerouslyPasteHTML(textarea.value);
                }

                textarea.classList.add('d-none');

                var container = editorElement.querySelector('.ql-container');
                if (container && textarea.classList.contains('is-invalid')) {
                    container.classList.add('border', 'border-danger');
                }

                var form = textarea.closest('form');
                if (form) {
                    form.addEventListener('submit', function () {
                        textarea.value = quill.getText().trim() === '' ? '' : quill.root.innerHTML;
                    });
                }
            });
        });
    </script>
@endpush
