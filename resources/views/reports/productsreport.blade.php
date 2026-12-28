@extends('layouts.app')

@section('title', 'Product Report - Store Manager')

@section('content')
    @push('styles')
        <style>
            @media print {

                .app-sidebar,
                .topbar,
                .d-print-none,
                .alert,
                .pagination {
                    display: none !important;
                }

                .app-main {
                    margin-left: 0 !important;
                }

                .main-content {
                    padding: 0 !important;
                }

                html,
                body {
                    background: #fff !important;
                }

                .card {
                    box-shadow: none !important;
                    border: 0 !important;
                }

                * {
                    -webkit-print-color-adjust: exact;
                    print-color-adjust: exact;
                }

                @page {
                    margin: 10mm;
                }
            }
        </style>
    @endpush

    @php
        $fmt = fn($n) => rtrim(rtrim(number_format((float) $n, 2), '0'), '.') ?: '0';
    @endphp
    <div class="card mb-3 border-0 shadow-sm" style="border-radius: 0.5rem">
        <div class="card-header d-flex justify-content-between align-items-center">
            <div>
                <h3 class="fw-bold text-dark mb-0">Product Report</h3>
                <span class="text-muted small">You can download the table as excel & You can import data using excel
                    file.</span>
                {{-- <span class="text-muted small">
                    Old Stock + Product IN - Product OUT = Balance &middot;
                    @if (request('start_date') || request('end_date'))
                        {{ request('start_date') ?: 'start' }} to {{ request('end_date') ?: 'today' }}
                    @else
                        all dates
                    @endif
                </span> --}}
            </div>
            <div class="d-flex gap-3">
                <div class="dropdown">
                    <button class="btn btn-outline-secondary btn-sm dropdown-toggle" type="button" data-bs-toggle="dropdown">
                        <i class="fa-solid fa-bolt me-1"></i> Actions
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end">
                        <li>
                            <a href="{{ route('reports.products.export', request()->query()) }}" class="dropdown-item">
                                <i class="fa-solid fa-file-excel me-2"></i>Export To Excel File
                            </a>
                        </li>
                    </ul>
                </div>
                <button type="button" class="btn btn-outline-secondary btn-sm d-print-none" data-bs-toggle="collapse"
                    data-bs-target="#filterPanel">
                    <i class="fa-solid fa-sliders me-1"></i>
                    <i class="bi bi-chevron-down chevron"></i>
                </button>
            </div>
        </div>
        {{-- filters --}}
        <div class="collapse" id="filterPanel">
            <div class="card-body">
                <form action="{{ route('reports.products') }}" method="GET" class="">
                    <div class="row g-3 mb-3">
                        <div class="col-md-4">
                            <label class="form-label fw-semibold">Search</label>
                            <select class="form-select js-example-basic-single" id="product_id" name="product_id">
                                <option value="">-- All Products --</option>
                                @foreach ($allProducts as $product)
                                    <option value="{{ $product->id }}"
                                        {{ request('product_id') == $product->id ? 'selected' : '' }}>
                                        {{ $product->name }} - {{ $product->code }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-semibold">Category</label>
                            <select name="category_id" class="form-select js-example-basic-single">
                                <option value="">All</option>
                                @foreach ($categories as $cat)
                                    <option value="{{ $cat->id }}"
                                        {{ request('category_id') == $cat->id ? 'selected' : '' }}>
                                        {{ $cat->name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-semibold">Stock now</label>
                            <select name="stock" class="form-select js-example-basic-single">
                                <option value="">All</option>
                                <option value="in" {{ request('stock') === 'in' ? 'selected' : '' }}>In stock</option>
                                <option value="low" {{ request('stock') === 'low' ? 'selected' : '' }}>
                                    Low stock
                                </option>
                                <option value="out" {{ request('stock') === 'out' ? 'selected' : '' }}>
                                    Out of stock
                                </option>
                            </select>
                        </div>
                    </div>
                    <div class="row g-3 mb-3">
                        {{-- <div class="col-md-1">
                            <label class="form-label fw-semibold">Low ≤</label>
                            <input type="number" min="0" name="low_at" class="form-control" value="{{ $lowAt }}">
                        </div> --}}
                        <div class="col-md-4">
                            <label class="form-label fw-semibold">From</label>
                            <input type="datetime-local" name="start_date" class="form-control"
                                value="{{ request('start_date') }}" />
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-semibold">To</label>
                            <input type="datetime-local" name="end_date" class="form-control"
                                value="{{ request('end_date') }}" />
                        </div>
                    </div>
                    <div class="d-flex col-12 gap-2">
                        <button type="submit" class="btn btn-primary">
                            <i class="fa-solid fa-magnifying-glass me-1"></i> Show
                        </button>
                        <a href="{{ route('reports.products') }}" class="btn btn-outline-secondary">Reset</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
    {{-- summary --}}
    <div class="row g-3 mb-3">
        <div class="col-md-3">
            <div class="card border-0 p-3 shadow-sm">
                <small class="text-muted fw-bold">Old Stock</small>
                <h4 class="fw-bold text-dark mb-0">{{ $fmt($totals['old']) }}</h4>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card border-0 p-3 shadow-sm">
                <small class="text-muted fw-bold">Product IN</small>
                <h4 class="fw-bold text-success mb-0">{{ $fmt($totals['in']) }}</h4>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card border-0 p-3 shadow-sm">
                <small class="text-muted fw-bold">Product OUT (Sold)</small>
                <h4 class="fw-bold text-danger mb-0">{{ $fmt($totals['out']) }}</h4>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card border-0 p-3 shadow-sm">
                <small class="text-muted fw-bold">Balance (Qty)</small>
                <h4 class="fw-bold text-primary mb-0">{{ $fmt($totals['balance']) }}</h4>
            </div>
        </div>
    </div>

    <div class="card border-0 shadow-sm">
        <div class="card-body border-bottom d-print-none">
            <div class="d-flex align-items-center gap-2">
                <label class="fw-semibold text-secondary small mb-0">Show</label>
                <select class="form-select form-select-sm" style="width: 80px" onchange="changePerPage(this.value)">
                    @foreach (['10', '25', '50', '100', 'all'] as $n)
                        <option value="{{ $n }}" {{ request('per_page', '10') == $n ? 'selected' : '' }}>
                            {{ $n === 'all' ? 'All' : $n }}
                        </option>
                    @endforeach
                </select>
                <span class="text-muted small ms-2">{{ number_format($totals['count']) }} products</span>
            </div>
        </div>

        <div class="table-responsive">
            <table class="table-hover mb-0 table align-middle">
                <thead class="table-light">
                    <tr>
                        <th class="ps-3">NO</th>
                        <th>Code</th>
                        <th>Product</th>
                        <th>Category</th>
                        <th class="text-end">Cost</th>
                        <th class="text-center">Old Stock</th>
                        <th class="text-center">Product IN</th>
                        <th class="text-center">Product OUT (Sold)</th>
                        <th class="text-center">Balance (Qty)</th>
                        <th class="text-end">Balance Value</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($products as $p)
                        @php
                            $m = $move[$p->id];
                            $cls =
                                $m['balance'] <= 0
                                    ? 'bg-danger'
                                    : ($m['balance'] <= $lowAt
                                        ? 'bg-warning text-dark'
                                        : 'bg-success');
                        @endphp
                        <tr>
                            <td class="text-muted fw-bold ps-3">{{ $products->firstItem() + $loop->index }}</td>
                            <td>{{ $p->code }}</td>
                            <td class="fw-semibold">{{ $p->name }}</td>
                            <td>{{ $p->category->name ?? '-' }}</td>
                            <td class="text-end">${{ number_format((float) $p->cost, 2) }}</td>
                            <td class="text-center">{{ $fmt($m['old']) }}</td>
                            <td class="text-success fw-bold text-center">{{ $fmt($m['in']) }}</td>
                            <td class="text-danger fw-bold text-center">{{ $fmt($m['out']) }}</td>
                            <td class="text-center"><span
                                    class="badge {{ $cls }}">{{ $fmt($m['balance']) }}</span></td>
                            <td class="text-end">${{ number_format($m['balance'] * (float) $p->cost, 2) }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="10" class="text-muted py-4 text-center">No products found for this filter.</td>
                        </tr>
                    @endforelse
                </tbody>
                @if ($products->count())
                    <tfoot class="table-light fw-bold">
                        <tr>
                            <td colspan="5" class="text-uppercase ps-3 text-end">Total (all filtered):</td>
                            <td class="text-center">{{ $fmt($totals['old']) }}</td>
                            <td class="text-success text-center">{{ $fmt($totals['in']) }}</td>
                            <td class="text-danger text-center">{{ $fmt($totals['out']) }}</td>
                            <td class="text-center">{{ $fmt($totals['balance']) }}</td>
                            <td class="text-end">${{ number_format($totals['value'], 2) }}</td>
                        </tr>
                    </tfoot>
                @endif
            </table>
        </div>

        @if ($products->hasPages())
            <div class="card-footer border-top-0 d-print-none bg-white py-3">
                <div class="d-flex justify-content-between align-items-center">
                    <div class="small text-muted">
                        Showing {{ $products->firstItem() }} to {{ $products->lastItem() }} of {{ $products->total() }}
                        results
                    </div>
                    <div>{{ $products->appends(request()->query())->links('pagination::bootstrap-4') }}</div>
                </div>
            </div>
        @endif
    </div>

    <script>
        function changePerPage(value) {
            const url = new URL(window.location.href);
            url.searchParams.set('per_page', value);
            url.searchParams.set('page', 1);
            window.location.href = url.toString();
        }
    </script>
@endsection
