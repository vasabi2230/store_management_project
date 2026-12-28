@extends('layouts.app')

@section('title', 'Users - Store Manager')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
    <div>
        <h3 class="fw-bold text-dark mb-0">Users</h3>
        <span class="text-muted small">Staff accounts and what each person is allowed to do.</span>
    </div>
    @can('users.create')
        <a href="{{ route('users.create') }}" class="btn btn-primary">
            <i class="fa-solid fa-plus me-1"></i> New User
        </a>
    @endcan
</div>

@if(session('error'))
    <div class="alert alert-danger alert-dismissible fade show" role="alert">
        <i class="fa-solid fa-triangle-exclamation me-2"></i>{{ session('error') }}
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
@endif

<div class="card border-0 shadow-sm">
    <div class="card-body border-bottom">
        <form method="GET" action="{{ route('users.index') }}"
              class="d-flex flex-wrap justify-content-between align-items-center gap-2">
            <div class="d-flex align-items-center gap-2">
                <label class="fw-semibold text-secondary small mb-0">Show</label>
                <select name="per_page" class="form-select form-select-sm" style="width: 80px;" onchange="this.form.submit()">
                    @foreach(['10', '25', '50', '100', 'all'] as $n)
                        <option value="{{ $n }}" {{ request('per_page', '10') == $n ? 'selected' : '' }}>
                            {{ $n === 'all' ? 'All' : $n }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="input-group" style="max-width: 340px;">
                <span class="input-group-text bg-white border-end-0">
                    <i class="fa-solid fa-magnifying-glass text-muted"></i>
                </span>
                <input type="text" name="search" class="form-control border-start-0 ps-0"
                       placeholder="Search name, email or phone..." value="{{ request('search') }}" autocomplete="off">
            </div>
        </form>
    </div>

    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th class="ps-3">NO</th>
                    <th>User</th>
                    <th>Phone</th>
                    <th>Branch</th>
                    <th>Role</th>
                    <th>Status</th>
                    <th>Last login</th>
                    <th class="text-center">Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse($users as $u)
                    <tr>
                        <td class="ps-3 text-muted fw-bold">{{ $users->firstItem() + $loop->index }}</td>
                        <td>
                            <div class="d-flex align-items-center gap-2">
                                @if($u->avatar)
                                    <img src="{{ $u->avatarUrl() }}" class="rounded-circle" width="36" height="36" style="object-fit: cover;" alt="">
                                @else
                                    <span class="rounded-circle bg-primary text-white d-inline-flex align-items-center justify-content-center fw-bold"
                                          style="width: 36px; height: 36px;">{{ strtoupper(substr($u->name, 0, 1)) }}</span>
                                @endif
                                <div>
                                    <div class="fw-semibold">{{ $u->name }}</div>
                                   <div class="text-muted small">{{ $u->username }} &middot; {{ $u->email }}</div>
                                </div>
                            </div>
                        </td>
                        <td>{{ $u->phone ?: '-' }}</td>
                        <td>{{ $u->isAdmin() && ! $u->branch_id ? 'All branches' : ($u->branch->name ?? '-') }}</td>
                        <td>
                            <span class="badge {{ $u->isAdmin() ? 'bg-primary' : 'bg-secondary' }}">{{ ucfirst($u->role) }}</span>
                            @unless($u->isAdmin())
                                <div class="text-muted small">{{ count($u->permissions ?? []) }} permissions</div>
                            @endunless
                        </td>
                        <td>
                            <span class="badge {{ $u->is_active ? 'bg-success' : 'bg-danger' }}">
                                {{ $u->is_active ? 'Active' : 'Off' }}
                            </span>
                        </td>
                        <td>{{ $u->last_login_at ? $u->last_login_at->format('d-m-Y H:i') : '-' }}</td>
                        <td class="text-center">
                            <div class="dropdown">
                                <button class="btn btn-sm btn-outline-secondary dropdown-toggle px-3" type="button" data-bs-toggle="dropdown">
                                    Action
                                </button>
                                <ul class="dropdown-menu dropdown-menu-end">
                                    @can('reports.view')
                                        <li>
                                            <a href="{{ route('reports.staff.show', $u->id) }}" class="dropdown-item">
                                                <i class="fa-solid fa-chart-line me-2"></i> Activity &amp; sales
                                            </a>
                                        </li>
                                    @endcan
                                    @can('users.edit')
                                        <li>
                                            <a href="{{ route('users.edit', $u->id) }}" class="dropdown-item">
                                                <i class="fa-solid fa-pen-to-square me-2"></i> Edit
                                            </a>
                                        </li>
                                        @if($u->id !== auth()->id())
                                            <li>
                                                <form action="{{ route('users.toggle', $u->id) }}" method="POST">
                                                    @csrf
                                                    @method('PATCH')
                                                    <button type="submit" class="dropdown-item">
                                                        <i class="fa-solid fa-power-off me-2"></i> {{ $u->is_active ? 'Switch off' : 'Switch on' }}
                                                    </button>
                                                </form>
                                            </li>
                                        @endif
                                    @endcan
                                    @can('users.delete')
                                        @if($u->id !== auth()->id())
                                            <li><hr class="dropdown-divider"></li>
                                            <li>
                                                <form action="{{ route('users.destroy', $u->id) }}" method="POST"
                                                      onsubmit="return confirm('Delete {{ addslashes($u->name) }}?')">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="dropdown-item text-danger">
                                                        <i class="fa-solid fa-trash me-2"></i> Delete
                                                    </button>
                                                </form>
                                            </li>
                                        @endif
                                    @endcan
                                </ul>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="text-center py-4 text-muted">No users found.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if($users->total() > 0)
        <div class="card-footer bg-white py-3 border-top-0">
            <div class="d-flex justify-content-between align-items-center">
                <div class="small text-muted">
                    Showing {{ $users->firstItem() }} to {{ $users->lastItem() }} of {{ $users->total() }} results
                </div>
                {{ $users->links('pagination::bootstrap-4') }}
            </div>
        </div>
    @endif
</div>
@endsection