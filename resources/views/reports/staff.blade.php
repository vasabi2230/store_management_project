@extends('layouts.app')

@section('title', 'Staff Report - Store Manager')

@section('content')
@php
    // 3725 seconds -> "1h 02m"
    $dur = function ($s) {
        $s = (int) $s;
        return floor($s / 3600) . 'h ' . str_pad((string) floor(($s % 3600) / 60), 2, '0', STR_PAD_LEFT) . 'm';
    };
@endphp
    <div class="card mb-3">
        <div class="card-header justify-content-between d-flex align-items-center">
        <div class="mb-3">
            <h3 class="fw-bold text-dark mb-0">Staff Report</h3>
            <span class="text-muted small">How long each person was active and how much he sold.</span>
        </div>

            <div class="d-flex align-items-center gap-3">
            <div class="dropdown">
                <button
                        class="btn btn-outline-secondary btn-sm dropdown-toggle"
                        type="button"
                        data-bs-toggle="dropdown"
                    >
                        <i class="fa-solid fa-bolt me-1"></i> Actions
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end">
                        <li>
                            <a href="{{ route('reports.staff.export', request()->query()) }}" class="dropdown-item">
                                <i class="fa-solid fa-file-excel me-2"></i>Export To Excel File
                            </a>
                        </li>
                </ul>
            </div>
            <button
                    type="button"
                    class="menu-toggle btn btn-outline-secondary btn-sm"
                    data-bs-toggle="collapse"
                    data-bs-target="#filterPanel"
                >
                    <i class="fa-solid fa-sliders me-1"></i>
                    <i class="bi bi-chevron-down chevron"></i>
                </button>
        </div>
        </div>
        {{-- filters --}}
        <div class="collapse" id="filterPanel">
            <div class="card-body">
                <form action="{{ route('reports.staff') }}" method="GET" class="row g-3 align-items-end">
                    <div class="col-md-4">
                        <label class="form-label fw-semibold">User</label>
                        <select name="user_id" class="form-select js-example-basic-single">
                            <option value="">All users</option>
                            @foreach($allUsers as $u)
                                <option value="{{ $u->id }}" {{ request('user_id') == $u->id ? 'selected' : '' }}>{{ $u->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-semibold">From</label>
                        <input type="date" name="start_date" class="form-control" value="{{ request('start_date') }}">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-semibold">To</label>
                        <input type="date" name="end_date" class="form-control" value="{{ request('end_date') }}">
                    </div>
                    <div class="col-md-4 d-flex gap-2">
                        <button type="submit" class="btn btn-primary"><i class="fa-solid fa-magnifying-glass me-1"></i> Show</button>
                        <a href="{{ route('reports.staff') }}" class="btn btn-outline-secondary">Reset</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
{{-- summary --}}
<div class="row g-3 mb-3">
    <div class="col-md-3"><div class="card p-3 border-0 shadow-sm">
        <small class="text-muted fw-bold">Active time</small>
        <h5 class="fw-bold text-dark mb-0">{{ $dur($totals['seconds']) }}</h5></div></div>
    <div class="col-md-3"><div class="card p-3 border-0 shadow-sm">
        <small class="text-muted fw-bold">Invoices</small>
        <h5 class="fw-bold text-dark mb-0">{{ number_format($totals['invoices']) }}</h5></div></div>
    <div class="col-md-3"><div class="card p-3 border-0 shadow-sm">
        <small class="text-muted fw-bold">Net sales</small>
        <h5 class="fw-bold text-primary mb-0">${{ number_format($totals['net'], 2) }}</h5></div></div>
    <div class="col-md-3"><div class="card p-3 border-0 shadow-sm">
        <small class="text-muted fw-bold">Returned</small>
        <h5 class="fw-bold text-danger mb-0">-${{ number_format($totals['returns'], 2) }}</h5></div></div>
</div>

<div class="card border-0 shadow-sm">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th class="ps-3">NO</th>
                    <th>User</th>
                    <th class="text-center">Logins</th>
                    <th class="text-center">Active time</th>
                    <th>Last login</th>
                    <th class="text-center">Invoices</th>
                    <th class="text-end">Sales</th>
                    <th class="text-end">Returns</th>
                    <th class="text-end">Net sales</th>
                    <th class="text-end">Paid</th>
                    <th class="text-end">Balance</th>
                </tr>
            </thead>
            <tbody>
                @forelse($rows as $row)
                    <tr>
                        <td class="ps-3 text-muted fw-bold">{{ $loop->iteration }}</td>
                        <td>
                            @if($row->user)
                                <a href="{{ route('reports.staff.show', ['id' => $row->user->id] + request()->only('start_date', 'end_date')) }}"
                                   class="fw-semibold text-primary text-decoration-none">{{ $row->user->name }}</a>
                                <span class="badge {{ $row->user->isAdmin() ? 'bg-primary' : 'bg-secondary' }}">{{ ucfirst($row->user->role) }}</span>
                                @unless($row->user->is_active)
                                    <span class="badge bg-danger">Off</span>
                                @endunless
                            @else
                                <span class="text-muted fst-italic">Old sales (made before the login system)</span>
                            @endif
                        </td>
                        <td class="text-center">{{ $row->logins }}</td>
                        <td class="text-center fw-bold">{{ $row->user ? $dur($row->seconds) : '-' }}</td>
                        <td>{{ $row->user && $row->user->last_login_at ? $row->user->last_login_at->format('d-m-Y H:i') : '-' }}</td>
                        <td class="text-center">{{ $row->invoices }}</td>
                        <td class="text-end">${{ number_format($row->gross, 2) }}</td>
                        <td class="text-end text-danger">-${{ number_format($row->returns, 2) }}</td>
                        <td class="text-end fw-bold text-primary">${{ number_format($row->net, 2) }}</td>
                        <td class="text-end text-success">${{ number_format($row->paid, 2) }}</td>
                        <td class="text-end text-danger">${{ number_format($row->balance, 2) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="11" class="text-center py-4 text-muted">No data for this filter.</td></tr>
                @endforelse
            </tbody>
            @if($rows->count())
                <tfoot class="table-light fw-bold">
                    <tr>
                        <td colspan="2" class="text-end text-uppercase ps-3">Total:</td>
                        <td class="text-center">{{ $totals['logins'] }}</td>
                        <td class="text-center">{{ $dur($totals['seconds']) }}</td>
                        <td></td>
                        <td class="text-center">{{ $totals['invoices'] }}</td>
                        <td class="text-end">${{ number_format($totals['gross'], 2) }}</td>
                        <td class="text-end text-danger">-${{ number_format($totals['returns'], 2) }}</td>
                        <td class="text-end text-primary">${{ number_format($totals['net'], 2) }}</td>
                        <td class="text-end text-success">${{ number_format($totals['paid'], 2) }}</td>
                        <td class="text-end text-danger">${{ number_format($totals['balance'], 2) }}</td>
                    </tr>
                </tfoot>
            @endif
        </table>
    </div>
</div>

<p class="text-muted small mt-3 mb-0">
    Active time = from each login to the logout (or to the last click, when the person did not log out).
    Net sales = sales minus what was returned.
</p>
@endsection