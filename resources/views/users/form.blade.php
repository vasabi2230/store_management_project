@extends('layouts.app')

@section('title', ($user->exists ? 'Edit User' : 'New User') . ' - Store Manager')

@section('content')
@php
    $perms  = old('permissions', $user->permissions ?? []);
    $labels = config('permissions.actions');
    $role   = old('role', $user->role);
@endphp

<div class="d-flex justify-content-between align-items-center mb-3">
    <div>
        <h3 class="fw-bold text-dark mb-0">{{ $user->exists ? 'Edit User' : 'New User' }}</h3>
        <span class="text-muted small">Tick what this person is allowed to do.</span>
    </div>
    <a href="{{ route('users.index') }}" class="btn btn-outline-secondary">
        <i class="fa-solid fa-arrow-left me-1"></i> Back to Users
    </a>
</div>

{{-- the error list and the red messages are shown by the layout --}}

<form method="POST" action="{{ $user->exists ? route('users.update', $user->id) : route('users.store') }}" autocomplete="off">
    @csrf
    @if($user->exists)
        @method('PUT')
    @endif

    <div class="card border-0 shadow-sm mb-3">
        <div class="card-body">
            <div class="row g-3">
                <div class="col-md-4">
                    <label class="form-label fw-semibold">Name <span class="text-muted fw-normal">(the username to log in)</span></label>
                    <input type="text" name="name" class="form-control @error('name') is-invalid @enderror"
                           value="{{ old('name', $user->name) }}" required>
                    @error('name') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
                <div class="col-md-4">
                    <label class="form-label fw-semibold">Email</label>
                    <input type="email" name="email" class="form-control @error('email') is-invalid @enderror"
                           value="{{ old('email', $user->email) }}" required>
                    @error('email') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
                <div class="col-md-4">
                    <label class="form-label fw-semibold">Phone</label>
                    <input type="text" name="phone" class="form-control @error('phone') is-invalid @enderror"
                           value="{{ old('phone', $user->phone) }}">
                    @error('phone') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>

                <div class="col-md-4">
                    <label class="form-label fw-semibold">
                        Password
                        @if($user->exists) <span class="text-muted fw-normal">(leave empty to keep it)</span> @endif
                    </label>
                    <input type="password" name="password" class="form-control" minlength="8"
                           autocomplete="new-password" {{ $user->exists ? '' : 'required' }}>
                </div>
                <div class="col-md-4">
                    <label class="form-label fw-semibold">Confirm password</label>
                    <input type="password" name="password_confirmation" class="form-control" minlength="8"
                           autocomplete="new-password">
                </div>
                <div class="col-md-2">
                    <label class="form-label fw-semibold">Role</label>
                    <select name="role" id="roleSelect" class="form-select">
                        <option value="staff" {{ $role === 'staff' ? 'selected' : '' }}>Staff</option>
                        <option value="admin" {{ $role === 'admin' ? 'selected' : '' }}>Admin</option>
                    </select>
                </div>
                <div class="col-md-4" id="branchBox">
                    <label class="form-label fw-semibold">
                        Branch <span class="text-muted fw-normal">(staff sell only the stock of this branch)</span>
                    </label>
                    @if(auth()->user()->isAdmin())
                        <select name="branch_id" id="branchSelect" class="form-select @error('branch_id') is-invalid @enderror">
                            <option value="">-- No branch --</option>
                            @foreach($branches as $branch)
                                <option value="{{ $branch->id }}" {{ (string) old('branch_id', $user->branch_id) === (string) $branch->id ? 'selected' : '' }}>
                                    {{ $branch->name }}
                                </option>
                            @endforeach
                        </select>
                        @error('branch_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        <div class="form-text" id="branchHelp"></div>
                    @else
                        <input type="text" class="form-control" value="{{ $user->branch->name ?? '-' }}" disabled>
                        <div class="form-text">Only an admin can change the branch.</div>
                    @endif
                </div>
                <div class="col-md-2 d-flex align-items-end">
                    <div class="form-check form-switch mb-2">
                        <input class="form-check-input" type="checkbox" name="is_active" id="isActive" value="1"
                               {{ old('is_active', $user->is_active) ? 'checked' : '' }}>
                        <label class="form-check-label fw-semibold" for="isActive">Active</label>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="card border-0 shadow-sm mb-3">
        <div class="card-body">
            <h5 class="fw-bold mb-1">Permissions</h5>
            <div id="adminNote" class="alert alert-info py-2 small" style="display: none;">
                An admin can do everything, so the boxes below are ignored.
            </div>

            <div class="table-responsive">
                <table class="table table-sm align-middle mb-0" id="permTable">
                    <thead class="table-light">
                        <tr>
                            <th>Module</th>
                            @foreach($labels as $label)
                                <th class="text-center">{{ $label }}</th>
                            @endforeach
                            <th class="text-center">All</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach(config('permissions.modules') as $module => $info)
                            <tr>
                                <td class="fw-semibold">{{ $info['label'] }}</td>
                                @foreach($labels as $action => $label)
                                    <td class="text-center">
                                        @if(in_array($action, $info['actions']))
                                            <input type="checkbox" class="form-check-input perm-box"
                                                   name="permissions[]" value="{{ $module }}.{{ $action }}"
                                                   {{ in_array($module . '.' . $action, $perms) ? 'checked' : '' }}>
                                        @endif
                                    </td>
                                @endforeach
                                <td class="text-center">
                                    <input type="checkbox" class="form-check-input row-all">
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="d-flex gap-2">
        <button type="submit" class="btn btn-primary">
            <i class="fa-solid fa-floppy-disk me-1"></i> Save User
        </button>
        <a href="{{ route('users.index') }}" class="btn btn-outline-secondary">Cancel</a>
    </div>
</form>

<script>
(function () {
    const roleSelect = document.getElementById('roleSelect');
    const note       = document.getElementById('adminNote');
    const boxes      = document.querySelectorAll('#permTable input[type=checkbox]');

    // an admin does not need ticks
    function checkRole() {
        const isAdmin = roleSelect.value === 'admin';
        note.style.display = isAdmin ? 'block' : 'none';
        boxes.forEach(function (box) { box.disabled = isAdmin; });

        // staff must have a branch; an admin can sell for every branch
        const branchSelect = document.getElementById('branchSelect');
        const help = document.getElementById('branchHelp');
        if (branchSelect) {
            branchSelect.required = !isAdmin;
            if (help) help.textContent = isAdmin ? 'An admin can sell for every branch, so a branch is optional.' : 'Required: this person can sell only the stock of this branch.';
        }
    }
    roleSelect.addEventListener('change', checkRole);
    checkRole();

    // the "All" box of a row ticks the whole row
    document.querySelectorAll('.row-all').forEach(function (all) {
        const row = all.closest('tr');
        const rowBoxes = row.querySelectorAll('.perm-box');

        function sync() { all.checked = rowBoxes.length > 0 && Array.from(rowBoxes).every(function (b) { return b.checked; }); }
        all.addEventListener('change', function () { rowBoxes.forEach(function (b) { b.checked = all.checked; }); });
        rowBoxes.forEach(function (b) { b.addEventListener('change', sync); });
        sync();
    });
})();
</script>
@endsection