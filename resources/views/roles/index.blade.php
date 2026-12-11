@extends('layouts.app')
@section('content')
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h3 class="fw-bold text-dark">Roles</h3>
        @can('roles.create')
            <a href="{{ route('roles.create') }}" class="btn btn-primary">Add Role</a>
        @endcan
    </div>
    <div class="card border-0 shadow-sm">
        <div class="card-body border-bottom">
            <form method="GET" action="{{ route('roles.index') }}"
                class="d-flex flex-wrap justify-content-between align-items-center gap-2">
                <div class="d-flex align-items-center gap-2">
                    <label class="fw-semibold text-secondary small mb-0">Show</label>
                    <select name="per_page" class="form-select form-select-sm" style="width: 80px;"
                        onchange="this.form.submit()">
                        @foreach (['10', '25', '50', '100', 'all'] as $n)
                            <option value="{{ $n }}" {{ request('per_page', '10') == $n ? 'selected' : '' }}>
                                {{ $n === 'all' ? 'All' : $n }}
                            </option>
                        @endforeach
                    </select>
                </div>
            </form>
            </div>
            <div class="table-responsive">
                <table class="table-hover mb-0 table align-middle">
                    <thead class="table-light">
                        <tr>
                            <th style="width: 10%;">id</th>
                            <th style="width: 30%;">Role Name</th>
                            <th style="width: 40%;">Description</th>
                            <th style="width: 20%;">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($roles as $role)
                            <tr>
                                <td style="width: 10%;">{{ $loop->iteration }}</td>
                                <td style="width: 30%;">{{ $role->name }}</td>
                                <td style="width: 40%;">{{ $role->description }}</td>
                                <td style="width: 20%;">
                                    <div class="dropdown">
                                        <button class="btn btn-sm btn-outline-secondary dropdown-toggle" type="button"
                                            id="dropdownMenuButton{{ $role->id }}" data-bs-toggle="dropdown"
                                            aria-expanded="false">
                                            Actions
                                        </button>
                                        <ul class="dropdown-menu dropdown-menu-end" aria-labelledby="dropdownMenuButton{{ $role->id }}">
                                            @can('roles.edit')
                                                <li><a class="dropdown-item" href="{{ route('roles.edit', $role->id) }}">Edit</a></li>
                                            @endcan
                                            @can('roles.delete')
                                                <li>
                                                    <form action="{{ route('roles.destroy', $role->id) }}" method="POST"
                                                        style="display:inline-block;">
                                                        @csrf
                                                        @method('DELETE')
                                                        <button type="submit" class="dropdown-item"
                                                            onclick="return confirm('Are you sure you want to delete this role?')">Delete</button>
                                                    </form>
                                                </li>
                                            @endcan
                                        </ul>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
    
    @endsection
