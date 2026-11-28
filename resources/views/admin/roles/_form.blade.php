@php
    $editing = isset($role) && $role;
    $selected = old('permissions', $editing ? $role->permissions->pluck('id')->all() : []);
    $permissionGroups = $permissions->groupBy(fn ($permission) => $permission->group ?: 'General');
@endphp

@csrf
@if ($editing)
    @method('PUT')
@endif

<div class="row g-3">
    <div class="col-md-6">
        <label for="label" class="form-label">Role name <span class="text-danger">*</span></label>
        <input type="text" id="label" name="label"
               value="{{ old('label', $role->label ?? '') }}"
               class="form-control @error('label') is-invalid @enderror"
               maxlength="255" placeholder="Support Lead" required>
        @error('label')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
        <div class="form-text">The internal key is generated from this name and never changes.</div>
    </div>

    <div class="col-md-6">
        <label for="description" class="form-label">Description</label>
        <input type="text" id="description" name="description"
               value="{{ old('description', $role->description ?? '') }}"
               class="form-control @error('description') is-invalid @enderror"
               maxlength="255" placeholder="What this role is for">
        @error('description')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>
</div>

<hr class="my-4">

<h2 class="h6 fw-semibold mb-1">Permissions</h2>
<p class="text-muted small mb-3">Select everything this role is allowed to do.</p>

@error('permissions')
    <div class="alert alert-danger py-2 small">{{ $message }}</div>
@enderror

<div class="row g-3">
    @foreach ($permissionGroups as $group => $groupPermissions)
        <div class="col-md-6">
            <div class="border rounded p-3 h-100">
                <div class="permission-group-title">{{ $group }}</div>

                @foreach ($groupPermissions as $permission)
                    <div class="form-check">
                        <input type="checkbox" class="form-check-input" id="permission-{{ $permission->id }}"
                               name="permissions[]" value="{{ $permission->id }}"
                               @checked(in_array($permission->id, $selected))>
                        <label class="form-check-label small" for="permission-{{ $permission->id }}">
                            {{ $permission->label }}
                            <span class="text-muted font-monospace d-block">({{ $permission->name }})</span>
                        </label>
                    </div>
                @endforeach
            </div>
        </div>
    @endforeach
</div>

<div class="d-flex flex-wrap gap-2 mt-4">
    <button type="submit" class="btn btn-primary">
        <i class="bi bi-check2 me-1"></i>{{ $editing ? 'Save changes' : 'Create role' }}
    </button>
    <a href="{{ route('admin.roles.index') }}" class="btn btn-light border">Cancel</a>
</div>
