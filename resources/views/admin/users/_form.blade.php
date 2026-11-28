@php
    $editing = isset($user) && $user;
    $editingSelf = $editingSelf ?? false;
    $selectedRoles = old('roles', $editing ? $user->roles->pluck('id')->all() : []);
    $selectedPermissions = old('permissions', $editing ? $user->directPermissions->pluck('id')->all() : []);
    $permissionGroups = $permissions->groupBy(fn ($permission) => $permission->group ?: 'General');
@endphp

@csrf
@if ($editing)
    @method('PUT')
@endif

<div class="row g-3">
    <div class="col-md-6">
        <label for="name" class="form-label">Full name <span class="text-danger">*</span></label>
        <input type="text" id="name" name="name"
               value="{{ old('name', $user->name ?? '') }}"
               class="form-control @error('name') is-invalid @enderror"
               maxlength="255" required>
        @error('name')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>

    <div class="col-md-6">
        <label for="email" class="form-label">Office email <span class="text-danger">*</span></label>
        <input type="email" id="email" name="email"
               value="{{ old('email', $user->email ?? '') }}"
               class="form-control @error('email') is-invalid @enderror"
               maxlength="255" required>
        @error('email')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
        <div class="form-text">This is the address the employee signs in with.</div>
    </div>

    <div class="col-md-4">
        <label for="employee_code" class="form-label">Employee code</label>
        <input type="text" id="employee_code" name="employee_code"
               value="{{ old('employee_code', $user->employee_code ?? '') }}"
               class="form-control @error('employee_code') is-invalid @enderror"
               maxlength="50" placeholder="EMP-0002">
        @error('employee_code')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>

    <div class="col-md-4">
        <label for="designation" class="form-label">Designation</label>
        <input type="text" id="designation" name="designation"
               value="{{ old('designation', $user->designation ?? '') }}"
               class="form-control @error('designation') is-invalid @enderror"
               maxlength="255" placeholder="Support Engineer">
        @error('designation')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>

    <div class="col-md-4">
        <label for="department" class="form-label">Department</label>
        <input type="text" id="department" name="department"
               value="{{ old('department', $user->department ?? '') }}"
               class="form-control @error('department') is-invalid @enderror"
               maxlength="255" placeholder="Operations">
        @error('department')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>

    <div class="col-md-4">
        <label for="phone" class="form-label">Phone</label>
        <input type="text" id="phone" name="phone"
               value="{{ old('phone', $user->phone ?? '') }}"
               class="form-control @error('phone') is-invalid @enderror"
               maxlength="30">
        @error('phone')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>

    <div class="col-md-4">
        <label for="password" class="form-label">
            Password
            @unless ($editing)
                <span class="text-danger">*</span>
            @endunless
        </label>
        <input type="password" id="password" name="password"
               class="form-control @error('password') is-invalid @enderror"
               autocomplete="new-password"
               @unless ($editing) required @endunless>
        @error('password')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
        @if ($editing)
            <div class="form-text">Leave empty to keep the current password.</div>
        @endif
    </div>

    <div class="col-md-4">
        <label for="password_confirmation" class="form-label">Confirm password</label>
        <input type="password" id="password_confirmation" name="password_confirmation"
               class="form-control" autocomplete="new-password">
    </div>

    <div class="col-12">
        <div class="form-check form-switch">
            <input type="checkbox" id="is_active" name="is_active" value="1" class="form-check-input"
                   @checked(old('is_active', $user->is_active ?? true))
                   @disabled($editingSelf)>
            <label for="is_active" class="form-check-label">Account is active</label>
            @error('is_active')
                <div class="text-danger small">{{ $message }}</div>
            @enderror
            @if ($editingSelf)
                <div class="form-text">You cannot deactivate your own account.</div>
            @endif
        </div>
    </div>
</div>

<hr class="my-4">

<h2 class="h6 fw-semibold mb-1">Roles</h2>
<p class="text-muted small mb-3">A role bundles a set of permissions.</p>

@if ($editingSelf)
    <div class="alert alert-light border small">
        You cannot change your own roles or permissions.
    </div>
@endif

<div class="row g-2 mb-4">
    @foreach ($roles as $role)
        <div class="col-sm-6 col-lg-4">
            <div class="form-check border rounded p-2 ps-4">
                <input type="checkbox" class="form-check-input" id="role-{{ $role->id }}"
                       name="roles[]" value="{{ $role->id }}"
                       @checked(in_array($role->id, $selectedRoles))
                       @disabled($editingSelf)>
                <label class="form-check-label" for="role-{{ $role->id }}">
                    <span class="fw-semibold">{{ $role->label }}</span>
                    @if ($role->description)
                        <span class="d-block text-muted small">{{ $role->description }}</span>
                    @endif
                </label>
            </div>
        </div>
    @endforeach
</div>

<h2 class="h6 fw-semibold mb-1">Direct permissions</h2>
<p class="text-muted small mb-3">Optional extras granted in addition to the roles above.</p>

<div class="row g-3">
    @foreach ($permissionGroups as $group => $groupPermissions)
        <div class="col-md-6">
            <div class="permission-group-title">{{ $group }}</div>
            @foreach ($groupPermissions as $permission)
                <div class="form-check">
                    <input type="checkbox" class="form-check-input" id="permission-{{ $permission->id }}"
                           name="permissions[]" value="{{ $permission->id }}"
                           @checked(in_array($permission->id, $selectedPermissions))
                           @disabled($editingSelf)>
                    <label class="form-check-label small" for="permission-{{ $permission->id }}">
                        {{ $permission->label }}
                        <span class="text-muted font-monospace">({{ $permission->name }})</span>
                    </label>
                </div>
            @endforeach
        </div>
    @endforeach
</div>

<div class="d-flex flex-wrap gap-2 mt-4">
    <button type="submit" class="btn btn-primary">
        <i class="bi bi-check2 me-1"></i>{{ $editing ? 'Save changes' : 'Create employee' }}
    </button>
    <a href="{{ $editing ? route('admin.users.show', $user) : route('admin.users.index') }}" class="btn btn-light border">
        Cancel
    </a>
</div>
