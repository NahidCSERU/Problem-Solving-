@php
    $editing = isset($category) && $category->exists;
@endphp

@csrf
@if ($editing)
    @method('PUT')
@endif

<div class="mb-3">
    <label for="name" class="form-label">Category name <span class="text-danger">*</span></label>
    <input type="text"
           id="name"
           name="name"
           value="{{ old('name', $category->name ?? '') }}"
           class="form-control @error('name') is-invalid @enderror"
           placeholder="e.g. Web Application"
           maxlength="100"
           required>
    @error('name')
        <div class="invalid-feedback">{{ $message }}</div>
    @enderror
</div>

<div class="mb-3">
    <label for="description" class="form-label">Description</label>
    <textarea id="description"
              name="description"
              rows="3"
              class="form-control @error('description') is-invalid @enderror"
              placeholder="What kind of projects belong to this category?"
              maxlength="1000">{{ old('description', $category->description ?? '') }}</textarea>
    @error('description')
        <div class="invalid-feedback">{{ $message }}</div>
    @enderror
</div>

<div class="mb-4">
    <input type="hidden" name="is_active" value="0">
    <div class="form-check form-switch">
        <input type="checkbox"
               id="is_active"
               name="is_active"
               value="1"
               class="form-check-input"
               @checked((string) old('is_active', $category->is_active ?? true) === '1' || old('is_active', $category->is_active ?? true) === true)>
        <label for="is_active" class="form-check-label">Active</label>
    </div>
    <div class="form-text">Inactive categories stay on existing projects but cannot be chosen for new ones.</div>
    @error('is_active')
        <div class="invalid-feedback d-block">{{ $message }}</div>
    @enderror
</div>

<div class="d-flex flex-wrap gap-2">
    <button type="submit" class="btn btn-primary">
        <i class="bi bi-check2 me-1"></i>{{ $editing ? 'Save changes' : 'Create category' }}
    </button>
    <a href="{{ route('admin.project-categories.index') }}" class="btn btn-light border">Cancel</a>
</div>
