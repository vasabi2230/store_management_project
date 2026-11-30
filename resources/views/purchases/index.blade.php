@extends('layouts.app')

@section('title', 'Purchases - Store Manager')

@section('content')
    <style>
        .menu-toggle .chevron {
            margin-left: auto;
            font-size: 0.75rem;
            transition: transform 0.25s;
        }
        .menu-toggle[aria-expanded='true'] .chevron {
            transform: rotate(180deg);
        }

        /* invoice popup */
        #purchaseModalBody #invoice-area {
            box-shadow: none !important;
        }

        /* printing from the popup: print ONLY the invoice */
        @media print {
            body > *:not(#purchaseDetailModal) {
                display: none !important;
            }
            .modal-backdrop {
                display: none !important;
            }

            html,
            body {
                background: #fff !important;
                height: auto !important;
                min-height: 0 !important;
            }

            #purchaseDetailModal {
                position: static !important;
                display: block !important;
                overflow: visible !important;
            }
            #purchaseDetailModal .modal-dialog {
                max-width: 100% !important;
                margin: 0 !important;
                height: auto !important;
                min-height: 0 !important;
            }
            #purchaseDetailModal .modal-content {
                border: 0 !important;
                border-radius: 0 !important;
                box-shadow: none !important;
                background: #fff !important;
            }
            #purchaseDetailModal .modal-body {
                overflow: visible !important;
                padding: 0 !important;
            }
            #purchaseModalBody #invoice-area {
                border: 0 !important;
                border-radius: 0 !important;
                padding: 12mm !important;
            }
            .d-print-none {
                display: none !important;
            }

            * {
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }
            @page {
                margin: 0;
            }
        }
    </style>

    @php
        $filterKeys = ['reference_no', 'supplier_id', 'branch_id', 'warehouse_id', 'payment_status', 'start_date', 'end_date', 'day'];
        $activeFilters = collect(request()->only($filterKeys))->filter(fn ($v) => $v !== null && $v !== '')->count();
    @endphp
    @if ($purchases->count())
        @php
            $sumTotal = $purchases->sum(fn ($s) => (float) ($s->grand_total));
            $sumPaid = $purchases->sum(fn ($s) => (float) ($s->paid));
            $sumBalance = $purchases->sum(fn ($s) => (float) ($s->balance));
        @endphp
    @endif
    <!-- ================= Filter Panel ================= -->
    <div class="card mb-1 border-0 shadow-sm">
        <div class="card-header d-flex align-items-center justify-content-between bg-white">
            <div>
                <h3 class="fw-bold text-dark mb-0"><i class="bi bi-bag-check menu-icon"></i> Purchases</h3>
                <span class="text-muted small">Track and manage all incoming stock purchases</span>
            </div>
            <div class="d-flex align-items-center gap-3">
                <span class="fw-bold fs-6">
                    <i class="fa-solid fa-filter me-2"></i>Filter Purchases
                    @if ($activeFilters)
                        <span class="badge bg-primary ms-1">{{ $activeFilters }} active</span>
                    @endif
                </span>
                <div class="dropdown">
                    <button
                        class="btn btn-outline-secondary btn-sm dropdown-toggle"
                        type="button"
                        data-bs-toggle="dropdown"
                    >
                        <i class="fa-solid fa-bolt me-1"></i> Actions
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end shadow-sm">
                        <li>
                            <a href="{{ route('purchases.create') }}" class="dropdown-item">
                                <i class="fa-solid fa-plus me-2"></i> Add Purchase
                            </a>
                        </li>
                        <li>
                            <button type="button" class="dropdown-item" onclick="exportSelectedPurchases()">
                                <i class="fa-solid fa-file-arrow-down me-2"></i> Export Selected
                            </button>
                        </li>
                        <li>
                            <button
                                type="button"
                                class="dropdown-item"
                                data-bs-toggle="modal"
                                data-bs-target="#importExcelModal"
                            >
                                <i class="fa-solid fa-file-arrow-up me-2"></i> Import From Excel/CSV
                            </button>
                        </li>
                    </ul>
                </div>
                <button
                    class="menu-toggle btn btn-sm btn-outline-secondary"
                    type="button"
                    data-bs-toggle="collapse"
                    data-bs-target="#filterPanel"
                    aria-expanded="{{ $activeFilters ? 'true' : 'false' }}"
                >
                    <i class="fa-solid fa-sliders me-1"></i>
                    <i class="bi bi-chevron-down chevron"></i>
                </button>
            </div>
        </div>

        <div id="filterPanel" class="collapse {{ $activeFilters ? 'show' : '' }}">
            <div class="card-body">
                <form id="filterForm" action="{{ route('purchases.index') }}" method="GET">
                    {{-- keep the live-search text and page size when filtering --}}
                    <input type="hidden" name="search" value="{{ request('search') }}" />
                    <input type="hidden" name="per_page" value="{{ request('per_page', 10) }}" />

                    <div class="row g-3">
                        <div class="col-md-4">
                            <label class="form-label fw-semibold">Reference No</label>
                            <input
                                type="text"
                                name="reference_no"
                                class="form-control"
                                placeholder="e.g. PUR-00012"
                                value="{{ request('reference_no') }}"
                            />
                        </div>

                        <div class="col-md-4">
                            <label class="form-label fw-semibold">Supplier</label>
                            <select name="supplier_id" class="form-select js-example-basic-single">
                                <option value="">Select Supplier</option>
                                @foreach ($suppliers as $supplier)
                                    <option
                                        value="{{ $supplier->id }}"
                                        {{ request('supplier_id') == $supplier->id ? 'selected' : '' }}
                                    >
                                        {{ $supplier->name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="col-md-4">
                            <label class="form-label fw-semibold">Payment Status</label>
                            <select name="payment_status" class="form-select">
                                <option value="">All</option>
                                <option value="pending" {{ request('payment_status') === 'pending' ? 'selected' : '' }}>
                                    Pending
                                </option>
                                <option value="partial" {{ request('payment_status') === 'partial' ? 'selected' : '' }}>
                                    Partial
                                </option>
                                <option value="paid" {{ request('payment_status') === 'paid' ? 'selected' : '' }}>
                                    Paid
                                </option>
                            </select>
                        </div>

                        <div class="col-md-4">
                            <label class="form-label fw-semibold">Branch</label>
                            <select name="branch_id" class="form-select js-example-basic-single">
                                <option value="">Select Branch</option>
                                @foreach ($branches as $branch)
                                    <option
                                        value="{{ $branch->id }}"
                                        {{ request('branch_id') == $branch->id ? 'selected' : '' }}
                                    >
                                        {{ $branch->name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="col-md-4">
                            <label class="form-label fw-semibold">Warehouse</label>
                            <select name="warehouse_id" class="form-select js-example-basic-single">
                                <option value="">Select Warehouse</option>
                                @foreach ($warehouses as $warehouse)
                                    <option
                                        value="{{ $warehouse->id }}"
                                        {{ request('warehouse_id') == $warehouse->id ? 'selected' : '' }}
                                    >
                                        {{ $warehouse->name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="col-md-4">
                            <label class="form-label fw-semibold">Day</label>
                            <select name="day" id="dayFilter" class="form-select">
                                <option value="">-- Custom range --</option>
                                <option value="today" {{ request('day') === 'today' ? 'selected' : '' }}>Today</option>
                                <option value="yesterday" {{ request('day') === 'yesterday' ? 'selected' : '' }}>
                                    Yesterday
                                </option>
                                <option value="last_7" {{ request('day') === 'last_7' ? 'selected' : '' }}>
                                    Last 7 days
                                </option>
                                <option value="this_month" {{ request('day') === 'this_month' ? 'selected' : '' }}>
                                    This month
                                </option>
                                <option value="last_month" {{ request('day') === 'last_month' ? 'selected' : '' }}>
                                    Last month
                                </option>
                            </select>
                        </div>

                        <div class="col-md-4">
                            <label class="form-label fw-semibold">Start Date</label>
                            <input
                                type="date"
                                name="start_date"
                                id="startDate"
                                class="form-control"
                                value="{{ request('start_date') }}"
                            />
                        </div>

                        <div class="col-md-4">
                            <label class="form-label fw-semibold">End Date</label>
                            <input
                                type="date"
                                name="end_date"
                                id="endDate"
                                class="form-control"
                                value="{{ request('end_date') }}"
                            />
                        </div>
                    </div>

                    <div class="d-flex mt-4 gap-2">
                        <button type="submit" class="btn btn-primary">
                            <i class="fa-solid fa-magnifying-glass me-1"></i> Submit
                        </button>
                        <a
                            href="{{ route('purchases.index', ['per_page' => request('per_page', 10)]) }}"
                            class="btn btn-outline-secondary"
                        >
                            <i class="fa-solid fa-rotate-left me-1"></i> Reset
                        </a>
                    </div>
                </form>
            </div>
        </div>
    </div>

    {{-- Success / error messages are shown by layouts/app.blade.php. This box is only for the export alert. --}}
    <div id="jsAlertContainer"></div>

    <div class="card border-0 shadow-sm">
        <div class="card-body border-bottom py-3">
            <div class="row align-items-center justify-content-between g-2">
                <!-- Show Per Page Dropdown -->
                <div class="d-flex align-items-center col-auto gap-2">
                    <label for="perPageSelect" class="fw-semibold text-secondary small mb-0">Show</label>
                    <select
                        id="perPageSelect"
                        class="form-select form-select-sm"
                        style="width: 80px"
                        onchange="changePerPage(this.value)"
                    >
                        <option value="10" {{ request('per_page', '10') == '10' ? 'selected' : '' }}>10</option>
                        <option value="25" {{ request('per_page') == '25' ? 'selected' : '' }}>25</option>
                        <option value="50" {{ request('per_page') == '50' ? 'selected' : '' }}>50</option>
                        <option value="100" {{ request('per_page') == '100' ? 'selected' : '' }}>100</option>
                        <option value="all" {{ request('per_page') == 'all' ? 'selected' : '' }}>All</option>
                    </select>
                </div>

                <!-- Live Search -->
                <div class="col-md-4">
                    <form id="autoSearchForm" action="{{ route('purchases.index') }}" method="GET" class="m-0">
                        <input type="hidden" name="per_page" value="{{ request('per_page', 10) }}" />
                        @foreach ($filterKeys as $fk)
                            @if (request()->filled($fk))
                                <input type="hidden" name="{{ $fk }}" value="{{ request($fk) }}" />
                            @endif
                        @endforeach
                        <div class="input-group">
                            <span class="input-group-text border-end-0 bg-white">
                                <i class="fa-solid fa-magnifying-glass text-muted"></i>
                            </span>
                            <input
                                type="text"
                                name="search"
                                id="liveSearchInput"
                                class="form-control border-start-0 ps-0"
                                placeholder="Search by reference no, supplier or branch..."
                                value="{{ request('search') }}"
                                autocomplete="off"
                            />
                            <button
                                type="button"
                                id="clearSearchBtn"
                                class="input-group-text bg-white border-start-0 text-muted {{ request('search') ? '' : 'd-none' }}"
                                title="Clear search"
                            >
                                <i class="fa-solid fa-xmark"></i>
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <!-- BULK DELETE FORM (wrapped so live search can swap just this part) -->
        <div id="listWrap">
            <form id="bulkForm" action="{{ route('purchases.bulkDelete') }}" method="POST">
                @csrf
                <div class="card-header d-flex align-items-center justify-content-between bg-white">
                    <h5 class="fw-bold text-secondary fs-6 mb-0 text-start">List Purchases</h5>
                    <button
                        type="submit"
                        class="btn btn-danger btn-sm rounded-2 d-none"
                        id="bulkDeleteBtn"
                        onclick="return confirm('Are you sure you want to delete selected items?');"
                    >
                        <i class="fa-solid fa-trash me-1"></i> Delete Selected
                    </button>
                </div>

                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table-hover mb-0 table align-middle">
                            <thead class="table-light">
                                <tr>
                                    <th class="ps-3">
                                        <input class="form-check-input" type="checkbox" id="selectAll" />
                                    </th>
                                    <th>Reference</th>
                                    <th>Date</th>
                                    <th>Supplier</th>
                                    <th>Branch / Warehouse</th>
                                    <th class="text-end">Total Amount</th>
                                    <th class="text-end">Paid</th>
                                    <th class="text-end">Balance</th>
                                    <th class="text-center">Status</th>
                                    <th class="text-center">Payment</th>
                                    <th>Created By</th>
                                    <th class="text-center">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($purchases as $purchase)
                                    <tr>
                                        <td class="ps-3">
                                            <input
                                                class="form-check-input purchase-checkbox"
                                                type="checkbox"
                                                name="selected_purchases[]"
                                                value="{{ $purchase->id }}"
                                            />
                                        </td>
                                        <td>
                                            <span class="fw-semibold text-dark">{{ $purchase->reference_no ?? '#' . $purchase->id }}</span>
                                        </td>
                                        <td>{{ \Carbon\Carbon::parse($purchase->date)->format('M d, Y') }}</td>
                                        <td>
                                            {{-- opens the invoice popup (the href is only a fallback if JavaScript fails) --}}
                                            <a
                                                href="{{ route('purchases.show', $purchase->id) }}"
                                                class="fw-semibold text-decoration-none view-purchase-btn"
                                                data-url="{{ route('purchases.show', $purchase->id) }}"
                                            >
                                                {{ $purchase->supplier->name ?? 'N/A' }}
                                            </a>
                                        </td>
                                        <td>
                                            {{ $purchase->branch->name ?? '-' }}
                                            @if ($purchase->warehouse)
                                                <small class="text-muted d-block">{{ $purchase->warehouse->name }}</small>
                                            @endif
                                        </td>
                                        <td class="text-end">
                                            <strong class="text-dark">${{ number_format($purchase->total_amount, 2) }}</strong>
                                        </td>
                                        <td class="text-success fw-bold text-end">
                                            ${{ number_format($purchase->paid ?? 0, 2) }}
                                        </td>
                                        <td class="text-danger fw-bold text-end">
                                            ${{ number_format($purchase->balance ?? 0, 2) }}
                                        </td>
                                        <td class="text-center">
                                            @php $status = $purchase->status ?? 'completed'; @endphp
                                            <span class="badge rounded-pill {{ $status === 'completed' ? 'bg-success-subtle text-success' : 'bg-secondary-subtle text-secondary' }}">
                                                {{ ucfirst($status) }}
                                            </span>
                                        </td>
                                        <td class="text-center">
                                            @php $pay = $purchase->payment_status ?? 'pending'; @endphp
                                            <span
                                                class="badge rounded-pill
                                        {{ $pay === 'paid' ? 'bg-success-subtle text-success' : ($pay === 'partial' ? 'bg-warning-subtle text-warning' : 'bg-danger-subtle text-danger') }}"
                                            >
                                                {{ ucfirst($pay) }}
                                            </span>
                                        </td>
                                        <td>{{ $purchase->user->name ?? 'System' }}</td>
                                        <td class="text-center">
                                            <div class="dropdown">
                                                <button
                                                    class="btn btn-sm btn-outline-secondary dropdown-toggle px-3"
                                                    type="button"
                                                    data-bs-toggle="dropdown"
                                                >
                                                    Action
                                                </button>
                                                <ul class="dropdown-menu dropdown-menu-end">
                                                    <li>
                                                        <a
                                                            href="{{ route('purchases.show', $purchase->id) }}"
                                                            class="dropdown-item view-purchase-btn"
                                                            data-url="{{ route('purchases.show', $purchase->id) }}"
                                                        >
                                                            <i class="fa-solid fa-eye me-2"></i>View Purchase
                                                        </a>
                                                    </li>
                                                    <li>
                                                        <a
                                                            href="{{ route('purchases.payments', $purchase->id) }}"
                                                            class="dropdown-item"
                                                        >
                                                            <i class="fa-solid fa-money-bill-wave me-2"></i> Payments
                                                        </a>
                                                    </li>
                                                    <li>
                                                        <a
                                                            href="{{ route('purchases.edit', $purchase->id) }}"
                                                            class="dropdown-item"
                                                        >
                                                            <i class="fa-solid fa-pen-to-square me-2"></i> Edit Purchase
                                                        </a>
                                                    </li>
                                                    <li><hr class="dropdown-divider" /></li>
                                                    <li>
                                                        <button
                                                            type="button"
                                                            class="dropdown-item text-danger"
                                                            onclick="confirmDelete({{ $purchase->id }}, '{{ $purchase->reference_no ?? ('Purchase #' . $purchase->id) }}')"
                                                        >
                                                            <i class="fa-solid fa-trash me-2"></i> Delete
                                                        </button>
                                                    </li>
                                                </ul>
                                            </div>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="12" class="text-muted py-5 text-center align-middle">
                                            <i class="fa-solid fa-box-open fs-2 text-secondary mb-2"></i>
                                            <hr class="mx-auto mb-2 w-25" />
                                            No purchases found.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                            <tfoot class="table-light">
                                <tr>
                                    <th class="ps-3"></th>
                                    <th>Reference</th>
                                    <th>Date</th>
                                    <th>Supplier</th>
                                    <th>Branch / Warehouse</th>
                                    <th class="text-end">${{ number_format($sumTotal , 2) }}</th>
                                    <th class="text-end">${{ number_format($sumPaid) }}</th>
                                    <th class="text-end">${{ number_format($sumBalance) }}</th>
                                    <th class="text-center">Status</th>
                                    <th class="text-center">Payment</th>
                                    <th>Created By</th>
                                    <th class="text-center">Actions</th>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </div>

                @if (method_exists($purchases, 'hasPages') && $purchases->hasPages())
                    <div class="card-footer border-top-0 bg-white py-3">
                        <div class="d-flex justify-content-between align-items-center">
                            <div class="small text-muted">
                                Showing {{ $purchases->firstItem() }} to {{ $purchases->lastItem() }} of {{ $purchases->total() }} results
                            </div>
                            <div>{{ $purchases->appends(request()->query())->links('pagination::bootstrap-4') }}</div>
                        </div>
                    </div>
                @endif
            </form>
        </div>
        {{-- /#listWrap --}}
    </div>

    <!-- Purchase Invoice Popup (filled by JavaScript) -->
    <div class="modal fade" id="purchaseDetailModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg modal-dialog-scrollable">
            <div class="modal-content rounded-4 border-0 shadow">
                <div class="modal-header border-bottom-0 d-print-none">
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body pt-0" id="purchaseModalBody"></div>
                <div class="modal-footer border-top-0 d-print-none">
                    <a href="#" id="purchaseModalFull" class="btn btn-outline-secondary">
                        <i class="fa-solid fa-up-right-from-square me-1"></i> Open full page
                    </a>
                    <button type="button" class="btn btn-primary" onclick="window.print()">
                        <i class="fa-solid fa-print me-1"></i> Print Invoice
                    </button>
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Delete Confirmation Modal -->
    <div class="modal fade" id="deleteConfirmModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content rounded-4 border-0 shadow">
                <div class="modal-body p-4 text-center">
                    <i class="fa-solid fa-triangle-exclamation text-danger fs-1 mb-3"></i>
                    <h4 class="fw-bold text-dark">Are you sure?</h4>
                    <p class="text-muted mb-4">
                        You are about to delete <strong id="deletePurchaseName" class="text-dark"></strong>
                    </p>
                    <form id="singleDeleteForm" action="" method="POST">
                        @csrf
                        @method('DELETE')
                        <div class="d-flex justify-content-center gap-2">
                            <button type="button" class="btn btn-light rounded-3 px-4" data-bs-dismiss="modal">
                                Cancel
                            </button>
                            <button type="submit" class="btn btn-danger rounded-3 fw-bold px-4">Yes, Delete It</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <!-- Import Excel/CSV Modal -->
    <div class="modal fade" id="importExcelModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content rounded-4 border-0 shadow">
                <div class="modal-header border-bottom-0 pb-0">
                    <h5 class="modal-title fw-bold">Import Purchases from CSV/Excel</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form action="{{ route('purchases.import') }}" method="POST" enctype="multipart/form-data">
                    @csrf
                    <div class="modal-body p-4">
                        <div class="mb-3">
                            <label class="form-label fw-semibold">Choose File (.csv, .xlsx)</label>
                            <input type="file" name="excel_file" class="form-control" required />
                        </div>
                        <div class="bg-light rounded-3 small text-muted p-3">
                            <strong class="d-block text-dark mb-1">Expected Columns (in order):</strong>
                            <code>date</code>, <code>supplier_id</code>, <code>branch_id</code>,
                            <code>warehouse_id</code>, <code>total_amount</code>
                        </div>
                    </div>
                    <div class="modal-footer border-top-0 pt-0">
                        <button type="button" class="btn btn-secondary rounded-3 px-4" data-bs-dismiss="modal">
                            Cancel
                        </button>
                        <button type="submit" class="btn btn-primary rounded-3 px-4">Upload & Import</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const wrap = document.getElementById('listWrap');
            const searchInput = document.getElementById('liveSearchInput');
            const searchForm = document.getElementById('autoSearchForm');
            const clearBtn = document.getElementById('clearSearchBtn');
            const filterForm = document.getElementById('filterForm');
            const perPageSelect = document.getElementById('perPageSelect');
            const detailModalEl = document.getElementById('purchaseDetailModal');
            document.body.appendChild(detailModalEl); // top level of the page, so printing can hide everything else
            const detailModal = new bootstrap.Modal(detailModalEl);

            let timer = null; // debounce timer
            let currentRequest = null; // AbortController of the newest request

            /* 1. Load the list in the background (no page refresh)
       mode: 'replace' = typing, 'push' = pagination, 'none' = back button */
            async function loadList(url, mode) {
                if (currentRequest) currentRequest.abort();
                const request = (currentRequest = new AbortController());

                wrap.style.transition = 'opacity .15s';
                wrap.style.opacity = '.45';

                try {
                    const res = await fetch(url, {
                        headers: { 'X-Requested-With': 'XMLHttpRequest' },
                        signal: request.signal,
                    });
                    if (!res.ok) throw new Error('HTTP ' + res.status);

                    const doc = new DOMParser().parseFromString(await res.text(), 'text/html');
                    const fresh = doc.getElementById('listWrap');
                    if (!fresh) throw new Error('List not found in response');

                    wrap.innerHTML = fresh.innerHTML;

                    if (mode === 'push') history.pushState({}, '', url);
                    if (mode === 'replace') history.replaceState({}, '', url);
                } catch (err) {
                    if (err.name === 'AbortError') return;
                    window.location.href = url; // anything else: fall back to a normal page load
                } finally {
                    if (currentRequest === request) wrap.style.opacity = '';
                }
            }

            /* Build a URL from the CURRENT address, changing only what we need */
            function urlWith(changes) {
                const u = new URL(window.location.href);
                Object.keys(changes).forEach(function (key) {
                    const value = changes[key];
                    value === null || value === '' ? u.searchParams.delete(key) : u.searchParams.set(key, value);
                });
                u.searchParams.delete('page');
                return u.toString();
            }

            /* 2. Live search (debounced, no reload) */
            function runSearch() {
                const text = searchInput.value.trim();
                clearBtn.classList.toggle('d-none', text === '');
                loadList(urlWith({ search: text }), 'replace');
            }

            searchInput.addEventListener('input', function () {
                clearBtn.classList.toggle('d-none', searchInput.value.trim() === '');
                clearTimeout(timer);
                timer = setTimeout(runSearch, 300);
            });

            searchForm.addEventListener('submit', function (e) {
                e.preventDefault();
                clearTimeout(timer);
                runSearch();
            });

            clearBtn.addEventListener('click', function () {
                searchInput.value = '';
                searchInput.focus();
                clearTimeout(timer);
                runSearch();
            });

            /* 3. Per-page dropdown + pagination links + back button */
            window.changePerPage = function (value) {
                loadList(urlWith({ per_page: value }), 'push');
            };

            wrap.addEventListener('click', function (e) {
                const link = e.target.closest('.pagination a');
                if (link) {
                    e.preventDefault();
                    loadList(link.href, 'push');
                    window.scrollTo({ top: 0, behavior: 'smooth' });
                }
            });

            window.addEventListener('popstate', function () {
                loadList(window.location.href, 'none');
            });

            /* 4. Filter panel: normal submit, but carry the latest search text + page size */
            if (filterForm) {
                filterForm.addEventListener('submit', function () {
                    filterForm.elements['search'].value = searchInput.value.trim();
                    filterForm.elements['per_page'].value = perPageSelect.value;
                });
            }

            const dayFilter = document.getElementById('dayFilter');
            const startDate = document.getElementById('startDate');
            const endDate = document.getElementById('endDate');
            if (dayFilter && startDate && endDate) {
                dayFilter.addEventListener('change', function () {
                    if (this.value) {
                        startDate.value = '';
                        endDate.value = '';
                    }
                });
                [startDate, endDate].forEach(function (el) {
                    el.addEventListener('change', function () {
                        dayFilter.value = '';
                    });
                });
            }

            /* 5. Select all / bulk delete button (event delegation, survives live search) */
            function toggleBulkState() {
                const btn = document.getElementById('bulkDeleteBtn');
                const checked = document.querySelectorAll('.purchase-checkbox:checked').length;
                if (btn) btn.classList.toggle('d-none', checked === 0);
            }

            wrap.addEventListener('change', function (e) {
                if (e.target.id === 'selectAll') {
                    document.querySelectorAll('.purchase-checkbox').forEach((cb) => (cb.checked = e.target.checked));
                    toggleBulkState();
                } else if (e.target.classList.contains('purchase-checkbox')) {
                    toggleBulkState();
                }
            });

            /* 6. Invoice popup: loads purchases.show and shows only its #invoice-area */
            let lastClick = 0; // ignore an old answer if another invoice was clicked quickly

            document.addEventListener('click', function (e) {
                const button = e.target.closest('.view-purchase-btn');
                if (!button) return;
                e.preventDefault();

                const thisClick = ++lastClick;
                const body = document.getElementById('purchaseModalBody');
                document.getElementById('purchaseModalFull').href = button.dataset.url;
                body.innerHTML = '<div class="text-center py-5"><div class="spinner-border text-primary"></div></div>';
                detailModal.show();

                fetch(button.dataset.url)
                    .then((r) => {
                        if (!r.ok) throw new Error('HTTP ' + r.status);
                        return r.text();
                    })
                    .then((html) => {
                        if (thisClick !== lastClick) return;
                        const invoice = new DOMParser()
                            .parseFromString(html, 'text/html')
                            .getElementById('invoice-area');
                        if (!invoice) throw new Error('invoice-area not found');
                        body.innerHTML = invoice.outerHTML;
                    })
                    .catch(() => {
                        if (thisClick !== lastClick) return;
                        body.innerHTML =
                            '<div class="alert alert-danger mb-0">Could not load the invoice. Try "Open full page".</div>';
                    });
            });
        });

        /* Used by onclick="..." in the HTML, so these must be OUTSIDE DOMContentLoaded */
        function confirmDelete(id, name) {
            document.getElementById('deletePurchaseName').textContent = '"' + name + '"';
            document.getElementById('singleDeleteForm').action = '/purchases/' + id;
            new bootstrap.Modal(document.getElementById('deleteConfirmModal')).show();
        }

        function exportSelectedPurchases() {
            const selectedIds = Array.from(document.querySelectorAll('.purchase-checkbox:checked')).map(
                (cb) => cb.value,
            );

            if (selectedIds.length === 0) {
                const container = document.getElementById('jsAlertContainer');
                container.innerHTML = `
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <i class="fa-solid fa-triangle-exclamation me-2"></i>Please select at least one purchase to export.
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>`;
                container.scrollIntoView({ behavior: 'smooth', block: 'center' });
                return;
            }

            window.location.href = "{{ route('purchases.export') }}?ids=" + selectedIds.join(',');
        }
    </script>
@endsection
