@extends('layouts.app')

@section('title', 'Stock transfers - Store Manager')

@section('content')
    @php
        $fmt = fn($n) => rtrim(rtrim(number_format((float) $n, 2), '0'), '.') ?: '0';
        $badge = [
            'pending' => 'bg-warning text-dark',
            'completed' => 'bg-success',
            'rejected' => 'bg-danger',
            'cancelled' => 'bg-secondary',
        ];
    @endphp

    <div class="card mb-1 border-0 shadow-sm" style="border-radius: 0.5rem">
        <div class="card-header d-flex justify-content-between align-items-center">
            <div>
                <h3 class="fw-bold text-dark mb-0"><i class="fa-solid fa-right-left me-1"></i> Stock transfers</h3>
                <span class="text-muted small">Move stock between branches, or between the warehouses of one branch. Many
                    products in one request.</span>
            </div>

            <div class="dropdown d-flex gap-3">
                <span class="fw-semibold text-dark fs-6 d-flex align-items-center">
                    <i class="fa-solid fa-filter me-2"></i>Filter Products
                </span>
                <button class="btn btn-outline-secondary btn-sm dropdown-toggle" type="button" data-bs-toggle="dropdown">
                    <i class="fa-solid fa-bolt me-1"></i> Actions
                </button>
                <ul class="dropdown-menu dropdown-menu-end">
                    <li> @can('transfers.create')
                            <a href="{{ route('transfers.create') }}" class="dropdown-item">
                                <i class="fa-solid fa-plus me-1"></i> New request
                            </a>
                        @endcan
                    </li>
                    <li>
                        <a href="{{ route('transfers.export', request()->query()) }}" class="dropdown-item">
                            <i class="fa-solid fa-file-excel me-1"></i> Export to Excel
                        </a>
                    </li>

                </ul>
                <button type="button" class="menu-toggle btn btn-outline-secondary btn-sm" data-bs-toggle="collapse"
                    data-bs-target="#filterPanel">
                    <i class="fa-solid fa-sliders me-1"></i>
                    <i class="bi bi-chevron-down chevron"></i>
                </button>
            </div>
        </div>
        <div class="collapse" id="filterPanel">
            <div class="card-body">
                <form method="GET" action="{{ route('transfers.index') }}">
                    <div class="row g-2 align-items-end">
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold mb-1">Search</label>
                            <input type="text" name="search" class="form-control"
                                placeholder="Reference, product name or code / IMEI..." value="{{ request('search') }}"
                                autocomplete="off">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold mb-1">Status</label>
                            <select name="status" class="form-select js-example-basic-single">
                                <option value="">All</option>
                                @foreach (['pending' => 'Waiting', 'completed' => 'Completed', 'rejected' => 'Rejected', 'cancelled' => 'Cancelled'] as $value => $label)
                                    <option value="{{ $value }}"
                                        {{ request('status') === $value ? 'selected' : '' }}>
                                        {{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold mb-1">Type</label>
                            <select name="type" class="form-select js-example-basic-single">
                                <option value="">All</option>
                                <option value="branches" {{ request('type') === 'branches' ? 'selected' : '' }}>Between
                                    branches
                                </option>
                                <option value="internal" {{ request('type') === 'internal' ? 'selected' : '' }}>Within a
                                    branch
                                </option>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold mb-1">From date</label>
                            <input type="date" name="start_date" class="form-control"
                                value="{{ request('start_date') }}">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold mb-1">To date</label>
                            <input type="date" name="end_date" class="form-control" value="{{ request('end_date') }}">
                        </div>
                    </div>
                    <div class="d-flex gqp-2 mt-4">
                        <button type="submit" class="btn btn-primary me-2">
                            <i class="fa-solid fa-search me-1"></i> Submit
                        </button>
                        <a href="{{ route('transfers.index') }}" class="btn btn-outline-secondary">
                            <i class="fa-solid fa-rotate-left me-1"></i> Reset</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
    @if ($waiting > 0)
        <div class="alert alert-warning d-flex justify-content-between align-items-center">
            <span><i class="fa-solid fa-bell me-2"></i><strong>{{ $waiting }}</strong> request(s) wait for an
                answer from {{ auth()->user()->isAdmin() ? 'the branches' : 'your branch' }}.</span>
            <a href="{{ route('transfers.index', ['status' => 'pending']) }}" class="btn btn-sm btn-warning">Show
                them</a>
        </div>
    @endif


    @if ($transfers->hasPages())
        <div class="card-footer border-top-0 bg-white py-3">
            <div class="d-flex justify-content-between align-items-center">
                <div class="small text-muted">Showing {{ $transfers->firstItem() }} to
                    {{ $transfers->lastItem() }} of {{ $transfers->total() }} results</div>
                <div>{{ $transfers->links('pagination::bootstrap-4') }}</div>
            </div>
        </div>
    @endif


    <div class="card border-0 shadow-sm">
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-3">Reference</th>
                            <th>Type</th>
                            <th>Products</th>
                            <th class="text-end">Total qty</th>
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
                                <td class="ps-3 fw-bold">{{ $t->reference_no }}<small
                                        class="text-muted d-block fw-normal">{{ $t->created_at?->format('d-m-Y H:i') }}</small>
                                </td>
                                <td>
                                    <span
                                        class="badge {{ $t->is_internal ? 'bg-info text-dark' : 'bg-light text-dark border' }}">{{ $t->typeLabel() }}</span>
                                </td>
                                <td>
                                    @foreach ($t->items->take(2) as $item)
                                        <div class="small"><strong>{{ $item->product->code ?? '' }}</strong>
                                            {{ $item->product->name ?? 'N/A' }} <span class="text-muted">x
                                                {{ $fmt($item->quantity) }}</span></div>
                                    @endforeach
                                    @if ($t->items->count() > 2)
                                        <span class="badge bg-secondary">+ {{ $t->items->count() - 2 }} more</span>
                                    @endif
                                </td>
                                <td class="text-end fw-bold">{{ $fmt($t->items->sum('quantity')) }}</td>
                                <td>
                                    {{ $t->fromBranch->name ?? '-' }}
                                    @if ($t->is_internal)
                                        <small class="text-muted d-block">{{ $t->fromWarehouse->name ?? '' }}</small>
                                    @endif
                                </td>
                                <td>
                                    {{ $t->toBranch->name ?? '-' }}
                                    <small class="text-muted d-block">{{ $t->toWarehouse->name ?? '' }}</small>
                                </td>
                                <td>{{ $t->requester->name ?? 'System' }}</td>
                                <td class="text-center"><span
                                        class="badge {{ $badge[$t->status] ?? 'bg-secondary' }}">{{ $t->status === 'pending' ? 'Waiting' : ucfirst($t->status) }}</span>
                                </td>
                                <td class="text-center">
                                    <a href="{{ route('transfers.show', $t->id) }}"
                                        class="btn btn-sm btn-outline-secondary px-3">
                                        {{ $t->canBeDecidedBy(auth()->user()) ? 'Answer' : 'View' }}
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="9" class="text-muted py-5 text-center">No transfer requests found.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    </div>
@endsection
