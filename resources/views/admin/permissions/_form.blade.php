@php
    $editing = isset($permission) && $permission;
    $groups = $groups ?? collect();
@endphp

@csrf
@if ($editing)
    @method('PUT')
@endif

<div class="row g-3">
    <div class="col-md-6">
        <label for="name" class="form-label">Permission key <span class="text-danger">*</span></label>
        <input type="text" id="name" name="name"
               value="{{ old('name', $permission->name ?? '') }}"
               class="form-control font-monospace @error('name') is-invalid @enderror"
               maxlength="100" placeholder="problems.archive" required>
        @error('name')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
        <div class="form-text">Lowercase, dotted key. Application routes check these names.</div>
    </div>

    <div class="col-md-6">
        <label for="label" class="form-label">Label <span class="text-danger">*</span></label>
        <input type="text" id="label" name="label"
               value="{{ old('label', $permission->label ?? '') }}"
               class="form-control @error('label') is-invalid @enderror"
               maxlength="255" placeholder="Archive problems" required>
        @error('label')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>

    <div class="col-md-6">
        <label for="group" class="form-label">Group</label>
        <input type="text" id="group" name="group"
               value="{{ old('group', $permission->group ?? '') }}"
               class="form-control @error('group') is-invalid @enderror"
               maxlength="100" list="permission-groups" placeholder="Problems">
        @error('group')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror

        <datalist id="permission-groups">
            @foreach ($groups as $group)
                <option value="{{ $group }}"></option>
            @endforeach
        </datalist>
    </div>
</div>

<div class="d-flex flex-wrap gap-2 mt-4">
    <button type="submit" class="btn btn-primary">
        <i class="bi bi-check2 me-1"></i>{{ $editing ? 'Save changes' : 'Create permission' }}
    </button>
    <a href="{{ route('admin.permissions.index') }}" class="btn btn-light border">Cancel</a>
</div>
