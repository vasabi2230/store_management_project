@extends('layouts.app')

@section('title', 'Stock transfers - Store Manager')

@section('content')
    @php
        $fmt = fn ($n) => rtrim(rtrim(number_format((float) $n, 2), '0'), '.') ?: '0';
        $badge = [
            'pending' => 'bg-warning text-dark',
            'completed' => 'bg-success',
            'rejected' => 'bg-danger',
            'cancelled' => 'bg-secondary',
        ];
    @endphp

    <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
        <div>
            <h3 class="fw-bold text-dark mb-0"><i class="fa-solid fa-right-left me-1"></i> Stock transfers</h3>
            <span class="text-muted small">Ask another branch for stock. The giving branch (or the admin) approves it.</span>
        </div>
        @can('transfers.create')
            <a href="{{ route('transfers.create') }}" class="btn btn-primary">
                <i class="fa-solid fa-plus me-1"></i> New request
            </a>
        @endcan
    </div>

    @if ($waiting > 0)
        <div class="alert alert-warning d-flex justify-content-between align-items-center">
            <span><i class="fa-solid fa-bell me-2"></i><strong>{{ $waiting }}</strong> request(s) wait for an answer from {{ auth()->user()->isAdmin() ? 'the branches' : 'your branch' }}.</span>
            <a href="{{ route('transfers.index', ['status' => 'pending']) }}" class="btn btn-sm btn-warning">Show them</a>
        </div>
    @endif

    <div class="card border-0 shadow-sm">
        <div class="card-body border-bottom py-3">
            <form method="GET" action="{{ route('transfers.index') }}" class="row g-2 align-items-center">
                <div class="col-md-3">
                    <select name="status" class="form-select" onchange="this.form.submit()">
                        <option value="">All statuses</option>
                        @foreach (['pending' => 'Waiting', 'completed' => 'Completed', 'rejected' => 'Rejected', 'cancelled' => 'Cancelled'] as $value => $label)
                            <option value="{{ $value }}" {{ request('status') === $value ? 'selected' : '' }}>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-4">
                    <input type="text" name="search" class="form-control" placeholder="Reference, product name or code..."
                           value="{{ request('search') }}" autocomplete="off">
                </div>
                <div class="col-auto">
                    <button class="btn btn-outline-secondary"><i class="fa-solid fa-magnifying-glass"></i></button>
                </div>
            </form>
        </div>

        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th class="ps-3">Reference</th>
                        <th>Product</th>
                        <th class="text-end">Quantity</th>
                        <th>From</th>
                        <th>To</th>
                        <th>Asked by</th>
                        <th class="text-center">Status</th>
                        <th class="text-center">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($transfers as $t)
                        <tr>
                            <td class="ps-3 fw-bold">{{ $t->reference_no }}<small class="text-muted d-block fw-normal">{{ $t->created_at?->format('d-m-Y H:i') }}</small></td>
                            <td>{{ $t->product->name ?? 'N/A' }}<small class="text-muted d-block">{{ $t->product->code ?? '' }}</small></td>
                            <td class="text-end fw-bold">{{ $fmt($t->quantity) }}</td>
                            <td>{{ $t->fromBranch->name ?? '-' }}</td>
                            <td>{{ $t->toBranch->name ?? '-' }}</td>
                            <td>{{ $t->requester->name ?? 'System' }}</td>
                            <td class="text-center"><span class="badge {{ $badge[$t->status] ?? 'bg-secondary' }}">{{ $t->status === 'pending' ? 'Waiting' : ucfirst($t->status) }}</span></td>
                            <td class="text-center">
                                <a href="{{ route('transfers.show', $t->id) }}" class="btn btn-sm btn-outline-secondary px-3">
                                    {{ $t->canBeDecidedBy(auth()->user()) ? 'Answer' : 'View' }}
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="text-muted py-5 text-center">No transfer requests yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($transfers->hasPages())
            <div class="card-footer border-top-0 bg-white py-3">
                <div class="d-flex justify-content-between align-items-center">
                    <div class="small text-muted">Showing {{ $transfers->firstItem() }} to {{ $transfers->lastItem() }} of {{ $transfers->total() }} results</div>
                    <div>{{ $transfers->links('pagination::bootstrap-4') }}</div>
                </div>
            </div>
        @endif
    </div>
@endsection
