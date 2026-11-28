@php
    $editing = isset($project) && $project->exists;
@endphp

@csrf
@if ($editing)
    @method('PUT')
@endif

<div class="row g-3">
    <div class="col-md-8">
        <label for="name" class="form-label">Project name <span class="text-danger">*</span></label>
        <input type="text"
               id="name"
               name="name"
               value="{{ old('name', $project->name ?? '') }}"
               class="form-control @error('name') is-invalid @enderror"
               placeholder="Enter project name"
               maxlength="255"
               required>
        @error('name')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>

    <div class="col-md-4">
        <label for="project_category_id" class="form-label">Category <span class="text-danger">*</span></label>
        <select id="project_category_id"
                name="project_category_id"
                class="form-select @error('project_category_id') is-invalid @enderror"
                required>
            <option value="">Choose a category</option>
            @foreach ($categories as $category)
                <option value="{{ $category->id }}"
                    @selected((string) old('project_category_id', $project->project_category_id ?? '') === (string) $category->id)>
                    {{ $category->name }}@unless ($category->is_active) (inactive) @endunless
                </option>
            @endforeach
        </select>
        @error('project_category_id')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>

    <div class="col-md-4">
        <label for="status" class="form-label">Status <span class="text-danger">*</span></label>
        <select id="status" name="status" class="form-select @error('status') is-invalid @enderror" required>
            @foreach (\App\Models\Project::STATUSES as $value => $label)
                <option value="{{ $value }}"
                    @selected(old('status', $project->status ?? \App\Models\Project::STATUS_PENDING) === $value)>
                    {{ $label }}
                </option>
            @endforeach
        </select>
        @error('status')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>

    <div class="col-md-4">
        <label for="start_date" class="form-label">Start date</label>
        <input type="date"
               id="start_date"
               name="start_date"
               value="{{ old('start_date', isset($project) && $project->start_date ? $project->start_date->format('Y-m-d') : '') }}"
               class="form-control @error('start_date') is-invalid @enderror">
        @error('start_date')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>

    <div class="col-md-4">
        <label for="expected_end_date" class="form-label">Expected end date</label>
        <input type="date"
               id="expected_end_date"
               name="expected_end_date"
               value="{{ old('expected_end_date', isset($project) && $project->expected_end_date ? $project->expected_end_date->format('Y-m-d') : '') }}"
               class="form-control @error('expected_end_date') is-invalid @enderror">
        <div class="form-text">The project duration is calculated from these dates.</div>
        @error('expected_end_date')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>
</div>

<div class="mt-3 mb-3">
    <label for="description" class="form-label">Project description <span class="text-danger">*</span></label>
    <textarea id="description"
              name="description"
              rows="8"
              class="form-control rich-input @error('description') is-invalid @enderror"
              placeholder="Describe the goals, scope and deliverables of the project">{{ old('description', $project->description ?? '') }}</textarea>
    @error('description')
        <div class="invalid-feedback d-block">{{ $message }}</div>
    @enderror
</div>

<div class="mb-3">
    <label for="attachments" class="form-label">Attachments</label>

    @include('partials.file-upload', [
        'inputId' => 'attachments',
        'inputName' => 'attachments[]',
        'maxFiles' => 10,
        'maxSizeMb' => 5,
        'maxVideoSizeMb' => 50,
        'hint' => 'Images or PDFs up to 5 MB, videos (MP4, WebM, OGG, MOV) up to 50 MB. Up to 10 files.',
    ])

    @error('attachments')
        <div class="invalid-feedback d-block">{{ $message }}</div>
    @enderror
    @error('attachments.*')
        <div class="invalid-feedback d-block">{{ $message }}</div>
    @enderror

    @if ($editing && $project->attachments->isNotEmpty())
        <div class="mt-3">
            <span class="section-label d-block mb-2">Current files</span>

            <div class="upload-preview">
                @foreach ($project->attachments as $attachment)
                    <div class="upload-item">
                        <div class="upload-item-thumb">
                            @if ($attachment->isImage())
                                <img src="{{ asset('storage/'.$attachment->path) }}"
                                     alt="{{ $attachment->original_name }}"
                                     loading="lazy">
                            @else
                                <i class="bi {{ $attachment->icon() }} fs-3 text-secondary" aria-hidden="true"></i>
                            @endif
                        </div>

                        <div class="upload-item-body">
                            <div class="upload-item-name" title="{{ $attachment->original_name }}">
                                <a href="{{ asset('storage/'.$attachment->path) }}"
                                   target="_blank" rel="noopener noreferrer"
                                   class="text-body text-decoration-none">
                                    {{ $attachment->original_name }}
                                </a>
                            </div>
                            <div class="upload-item-size">{{ $attachment->humanSize() }}</div>
                        </div>
                    </div>
                @endforeach
            </div>

            <div class="form-text">Delete a file from the project page.</div>
        </div>
    @endif
</div>

@unless ($editing)
    <div class="border-top pt-3 mt-4">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
            <div>
                <h2 class="h6 fw-semibold mb-1">Team members</h2>
                <p class="text-muted small mb-0">Optional. Members can also be assigned later from the project page.</p>
            </div>
            <button type="button" class="btn btn-sm btn-light border" id="add-member">
                <i class="bi bi-person-plus me-1"></i>Add member
            </button>
        </div>

        <div id="member-rows" class="d-flex flex-column gap-2 mt-3"></div>

        <datalist id="project-role-options">
            @foreach ($defaultRoles as $roleName)
                <option value="{{ $roleName }}"></option>
            @endforeach
        </datalist>

        <template id="member-template">
            <div class="row g-2 align-items-center member-row">
                <div class="col-12 col-md-7">
                    <select name="members[__INDEX__][user_id]" class="form-select form-select-sm" aria-label="Employee">
                        <option value="">Choose an employee</option>
                        @foreach ($employees as $employee)
                            <option value="{{ $employee->id }}">
                                {{ $employee->name }}@if ($employee->designation) &mdash; {{ $employee->designation }} @endif
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-9 col-md-4">
                    <input type="text"
                           name="members[__INDEX__][role_name]"
                           class="form-control form-control-sm"
                           list="project-role-options"
                           placeholder="Role, e.g. Frontend Developer"
                           maxlength="60">
                </div>
                <div class="col-3 col-md-1 text-end">
                    <button type="button" class="btn btn-sm btn-outline-danger remove-member" aria-label="Remove member">
                        <i class="bi bi-x-lg"></i>
                    </button>
                </div>
            </div>
        </template>
    </div>
@endunless

<div class="d-flex flex-wrap gap-2 mt-4">
    <button type="submit" class="btn btn-primary">
        <i class="bi bi-check2 me-1"></i>{{ $editing ? 'Save changes' : 'Create project' }}
    </button>
    <a href="{{ $editing ? route('projects.show', $project) : route('projects.index') }}" class="btn btn-light border">Cancel</a>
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

            var rows = document.getElementById('member-rows');
            var template = document.getElementById('member-template');
            var addButton = document.getElementById('add-member');
            var nextIndex = 0;

            function addRow() {
                if (!rows || !template) {
                    return;
                }

                var markup = template.innerHTML.replace(/__INDEX__/g, String(nextIndex++));
                var wrapper = document.createElement('div');
                wrapper.innerHTML = markup.trim();
                rows.appendChild(wrapper.firstElementChild);
            }

            if (addButton) {
                addButton.addEventListener('click', addRow);
            }

            if (rows) {
                rows.addEventListener('click', function (event) {
                    var button = event.target.closest('.remove-member');

                    if (button) {
                        button.closest('.member-row').remove();
                    }
                });
            }
        });
    </script>
@endpush
