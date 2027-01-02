@extends('layouts.app')

@section('title', 'Stock of all branches - Store Manager')

@section('content')
    @php
        $fmt = fn($n) => rtrim(rtrim(number_format((float) $n, 2), '0'), '.') ?: '0';
        $groups = $warehouses->groupBy('branch_id');
        $filtering = request()->hasAny(['search', 'category_id', 'branch_id', 'warehouse_id', 'stock']);
        $grandTotal = array_sum($columnTotals);
    @endphp


    <div class="card mb-1 border-0 shadow-sm" style="border-radius: 0.5rem">
        <div class="card-header d-flex justify-content-between align-items-center">
            <div>
                <h3 class="fw-bold text-dark mb-0"><i class="bi bi-boxes me-1"></i> Stock of all branches</h3>
                <span class="text-muted small">Every product in every warehouse, grouped by branch.
                    {{ number_format($count) }}
                    product(s).</span>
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
                                <i class="fa-solid fa-right-left me-1"></i> Request transfer
                            </a>
                        @endcan
                    </li>
                    <li>
                        <a href="{{ route('stock.export', request()->query()) }}" class="dropdown-item">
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
            {{-- <div class="d-flex gap-2">
                @can('transfers.create')
                    <a href="{{ route('transfers.create') }}" class="btn btn-outline-primary">
                        <i class="fa-solid fa-right-left me-1"></i> Request transfer
                    </a>
                @endcan
                <a href="{{ route('stock.export', request()->query()) }}" class="btn btn-success">
                    <i class="fa-solid fa-file-excel me-1"></i> Export to Excel
                </a>
            </div> --}}
        </div>


        {{-- filters --}}
        <div class="collapse" id="filterPanel">
            <div class="card-body">
                <form method="GET" action="{{ route('stock.index') }}" class="row g-2 align-items-end" id="stockFilter">
                    <div class="col-md-4">
                        <label class="form-label fw-semibold">Search</label>
                        <input type="text" name="search" class="form-control" placeholder="Product name or code..."
                            value="{{ request('search') }}" autocomplete="off">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-semibold">Category</label>
                        <select name="category_id" class="form-select js-example-basic-single">
                            <option value="">All categories</option>
                            @foreach ($categories as $category)
                                <option value="{{ $category->id }}"
                                    {{ request('category_id') == $category->id ? 'selected' : '' }}>{{ $category->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-semibold">Branch</label>
                        <select name="branch_id" class="form-select js-example-basic-single">
                            <option value="">All branches</option>
                            @foreach ($branches as $branch)
                                <option value="{{ $branch->id }}"
                                    {{ request('branch_id') == $branch->id ? 'selected' : '' }}>
                                    {{ $branch->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-semibold">Warehouse</label>
                        <select name="warehouse_id" class="form-select js-example-basic-single">
                            <option value="">All warehouses</option>
                            @foreach ($allWarehouses as $w)
                                <option value="{{ $w->id }}"
                                    {{ request('warehouse_id') == $w->id ? 'selected' : '' }}>
                                    {{ $w->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-semibold">Stock</label>
                        <select name="stock" class="form-select">
                            <option value="">All</option>
                            <option value="in" {{ request('stock') === 'in' ? 'selected' : '' }}>In stock</option>
                            <option value="low" {{ request('stock') === 'low' ? 'selected' : '' }}>Low (up to
                                {{ $lowAt }})</option>
                            <option value="out" {{ request('stock') === 'out' ? 'selected' : '' }}>Out of stock</option>
                        </select>
                    </div>
                    <div class="col-md-1">
                        <label class="form-label fw-semibold">Low at</label>
                        <input type="number" min="0" name="low_at" class="form-control"
                            value="{{ $lowAt }}">
                    </div>

                    <div class="col-12 d-flex gap-2 mt-3">
                        <button type="submit" class="btn btn-primary"><i class="fa-solid fa-magnifying-glass me-1"></i>
                            Show</button>
                        <a href="{{ route('stock.index') }}" class="btn btn-outline-secondary"><i
                                class="fa-solid fa-rotate-left me-1"></i> Reset</a>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div class="card border-0 shadow-sm">
        <div class="card-body border-bottom py-3">
            <div class="row align-items-center justify-content-between g-2">
                <div class="d-flex align-items-center col-auto gap-2">
                    <label class="fw-semibold text-secondary small mb-0">Show</label>
                    <select name="per_page" class="form-select form-select-sm" style="width: 80px"
                        onchange="this.form.submit()">
                        @foreach (['10', '25', '50', '100', 'all'] as $n)
                            <option value="{{ $n }}" {{ request('per_page', '10') == $n ? 'selected' : '' }}>
                                {{ $n === 'all' ? 'All' : $n }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
        </div>
        <div class="table-responsive">
            <table class="table table-hover table-bordered align-middle mb-0">
                <thead class="table-light">
                    <tr class="align-middle text-center">
                        <th rowspan="2" class="ps-3">Code</th>
                        <th rowspan="2">Product</th>
                        <th rowspan="2">Category</th>
                        @foreach ($groups as $group)
                            <th colspan="{{ $group->count() + ($group->count() > 1 ? 1 : 0) }}"
                                class="text-center bg-light">
                                <i
                                    class="fa-solid fa-code-branch me-1 text-muted"></i>{{ $group->first()->branch->name ?? 'No branch' }}
                            </th>
                        @endforeach
                        <th rowspan="2" class="text-end">Total</th>
                    </tr>
                    <tr>
                        @foreach ($groups as $group)
                            @foreach ($group as $w)
                                <th class="text-end small fw-semibold">{{ $w->name }}</th>
                            @endforeach
                            @if ($group->count() > 1)
                                <th class="text-end small fw-bold">Branch total</th>
                            @endif
                        @endforeach
                    </tr>
                </thead>
                <tbody>
                    @forelse ($products as $product)
                        @php $rowTotal = 0; @endphp
                        <tr>
                            <td class="ps-3"><span class="badge bg-light text-dark border">{{ $product->code }}</span>
                            </td>
                            <td class="fw-semibold">
                                {{ $product->name }}
                                <small class="text-muted d-block">{{ $product->unit->name ?? '' }}</small>
                            </td>
                            <td class="text-center"><span
                                    class="badge bg-light border text-dark">{{ $product->category->name ?? 'N/A' }}</span>
                            </td>
                            @foreach ($groups as $group)
                                @php $branchTotal = 0; @endphp
                                @foreach ($group as $w)
                                    @php
                                        $q = (float) ($cells[$product->id][$w->id] ?? 0);
                                        $branchTotal += $q;
                                    @endphp
                                    <td
                                        class="text-end {{ $q <= 0 ? 'text-muted' : ($q <= $lowAt ? 'text-warning fw-bold' : '') }}">
                                        {{ $fmt($q) }}</td>
                                @endforeach
                                @if ($group->count() > 1)
                                    <td class="text-end fw-bold bg-light">{{ $fmt($branchTotal) }}</td>
                                @endif
                                @php $rowTotal += $branchTotal; @endphp
                            @endforeach
                            <td class="text-end fw-bold {{ $rowTotal <= 0 ? 'text-danger' : '' }}">
                                {{ $fmt($rowTotal) }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ 4 + $warehouses->count() + $groups->filter(fn($g) => $g->count() > 1)->count() }}"
                                class="text-muted py-5 text-center">
                                <i class="fa-solid fa-box-open fs-2 text-secondary mb-2"></i><br>
                                No products found.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
                @if ($products->count())
                    <tfoot class="table-light fw-bold">
                        <tr>
                            <td colspan="3" class="text-uppercase ps-3 text-end">Total (all filtered products):
                            </td>
                            @foreach ($groups as $group)
                                @php $sumBranch = 0; @endphp
                                @foreach ($group as $w)
                                    @php $sumBranch += (float) ($columnTotals[$w->id] ?? 0); @endphp
                                    <td class="text-end">{{ $fmt($columnTotals[$w->id] ?? 0) }}</td>
                                @endforeach
                                @if ($group->count() > 1)
                                    <td class="text-end">{{ $fmt($sumBranch) }}</td>
                                @endif
                            @endforeach
                            <td class="text-end text-primary">{{ $fmt($grandTotal) }}</td>
                        </tr>
                    </tfoot>
                @endif
            </table>
        </div>

        @if ($products->hasPages())
            <div class="card-footer border-top-0 bg-white py-3">
                <div class="d-flex justify-content-between align-items-center">
                    <div class="small text-muted">
                        Showing {{ $products->firstItem() }} to {{ $products->lastItem() }} of
                        {{ $products->total() }}
                        results
                    </div>
                    <div>{{ $products->links('pagination::bootstrap-4') }}</div>
                </div>
            </div>
        @endif
    </div>
@endsection
