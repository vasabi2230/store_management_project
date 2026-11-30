@extends('layouts.app')

@section('title', 'Customer Report - Store Manager')

@section('content')
    @push('styles')
        <style>
            #customerModalBody #invoice-area {
                box-shadow: none !important;
            }

            @media print {
                /* normal page: print only the report */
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

                /* popup open: print ONLY the popup content */
                body.modal-open > *:not(#customerModal) {
                    display: none !important;
                }

                body.modal-open .modal-backdrop {
                    display: none !important;
                }

                body.modal-open #customerModal {
                    position: static !important;
                    display: block !important;
                    overflow: visible !important;
                }

                body.modal-open #customerModal .modal-dialog {
                    max-width: 100% !important;
                    margin: 0 !important;
                    height: auto !important;
                    min-height: 0 !important;
                }

                body.modal-open #customerModal .modal-content {
                    border: 0 !important;
                    border-radius: 0 !important;
                    box-shadow: none !important;
                    background: #fff !important;
                }

                body.modal-open #customerModal .modal-body {
                    overflow: visible !important;
                    padding: 0 !important;
                }

                body.modal-open #customerModalBody #invoice-area {
                    border: 0 !important;
                    border-radius: 0 !important;
                    padding: 12mm !important;
                }
            }
        </style>
    @endpush

    @php $fmt = fn ($n) => rtrim(rtrim(number_format((float) $n, 2), '0'), '.') ?: '0'; @endphp

    {{-- --}}
    <div class="card mb-3 border-0 shadow-sm" style="border-radius: 0.5rem">
        <div class="card-header d-flex justify-content-between align-items-center">
            <div>
                <h3 class="fw-bold text-dark mb-0">Customer Report</h3>
                <span class="text-muted small">
                    What each customer bought. Click a name to see the invoices.
                    @if (request('start_date') || request('end_date'))
                        &middot; {{ request('start_date') ?: 'start' }} to {{ request('end_date') ?: 'today' }}
                    @endif
                </span>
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
                        {{-- <li><a href="{{ route('sales.create') }}" class="dropdown-item"><i class="fa-solid fa-plus me-1"></i> Add Sale</a></li> --}}
                        {{-- <li>
                    <a href="{{ route('reports.sales.export', request()->query()) }}" class="dropdown-item">
                        <i class="fa-solid fa-file-lines me-2"></i>Export To Excel File
                    </a>
                </li> --}}
                        {{-- <li><button type="button" class="dropdown-item" data-bs-toggle="modal" data-bs-target="#importExcelModal"><i class="fa-solid fa-file-arrow-down me-2"></i>Import From Excel File</button></li> --}}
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
                <form action="{{ route('reports.customers') }}" method="GET" class="row g-3 align-items-end">
                    <div class="row g-3">
                        <div class="col-md-4">
                            <label class="form-label fw-semibold">Customer</label>
                            <input
                                type="text"
                                name="search"
                                class="form-control"
                                placeholder="Search name"
                                value="{{ request('search') }}"
                            />
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-semibold">From</label>
                            <input
                                type="datetime-local"
                                name="start_date"
                                class="form-control"
                                value="{{ request('start_date') }}"
                            />
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-semibold">To</label>
                            <input
                                type="datetime-local"
                                name="end_date"
                                class="form-control"
                                value="{{ request('end_date') }}"
                            />
                        </div>
                    </div>
                    {{-- <div class="col-md-2">
                <div class="form-check mb-2">
                    <input class="form-check-input" type="checkbox" name="only_balance" value="1" id="onlyBalance" {{ request('only_balance') ? 'checked' : '' }}>
                    <label class="form-check-label" for="onlyBalance">Only with balance</label>
                </div>
            </div> --}}
                    <div class="col-md-3 d-flex gap-2">
                        <button type="submit" class="btn btn-primary">
                            <i class="fa-solid fa-magnifying-glass me-1"></i> Show
                        </button>
                        <a href="{{ route('reports.customers') }}" class="btn btn-outline-secondary">Reset</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
    {{-- summary --}}
    <div class="row g-3 mb-3">
        <div class="col-md-3">
            <div class="card border-0 p-3 shadow-sm">
                <small class="text-muted fw-bold">Customers</small>
                <h4 class="fw-bold text-dark mb-0">{{ number_format($totals['customers']) }}</h4>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card border-0 p-3 shadow-sm">
                <small class="text-muted fw-bold">Total Qty</small>
                <h4 class="fw-bold text-dark mb-0">{{ $fmt($totals['qty']) }}</h4>
            </div>
        </div>
        <div class="col-md-2">
            <div class="card border-0 p-3 shadow-sm">
                <small class="text-muted fw-bold">Total</small>
                <h4 class="fw-bold text-primary mb-0">${{ number_format($totals['grand_total'], 2) }}</h4>
            </div>
        </div>
        <div class="col-md-2">
            <div class="card border-0 p-3 shadow-sm">
                <small class="text-muted fw-bold">Paid</small>
                <h4 class="fw-bold text-success mb-0">${{ number_format($totals['paid'], 2) }}</h4>
            </div>
        </div>
        <div class="col-md-2">
            <div class="card border-0 p-3 shadow-sm">
                <small class="text-muted fw-bold">Balance</small>
                <h4 class="fw-bold text-danger mb-0">${{ number_format($totals['balance'], 2) }}</h4>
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
            </div>
        </div>

        <div class="table-responsive">
            <table class="table-hover mb-0 table align-middle">
                <thead class="table-light">
                    <tr>
                        <th class="ps-3">NO</th>
                        <th>Customer</th>
                        <th class="text-center">Invoices</th>
                        <th class="text-center">Total Qty</th>
                        <th class="text-end">Total</th>
                        <th class="text-end">Paid</th>
                        <th class="text-end">Balance</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($customers as $row)
                        @php $url = route('reports.customers.show', array_merge(['id' => $row->id], request()->only('start_date', 'end_date'))); @endphp
                        <tr>
                            <td class="text-muted fw-bold ps-3">{{ $customers->firstItem() + $loop->index }}</td>
                            <td>
                                {{-- opens the popup (the href is only a fallback if JavaScript fails) --}}
                                <a
                                    href="{{ $url }}"
                                    class="view-customer-btn fw-bold text-primary text-decoration-none"
                                    data-url="{{ $url }}"
                                    data-name="{{ $row->name }}"
                                >
                                    <i class="fa-solid fa-user me-1"></i> {{ $row->name }}
                                </a>
                            </td>
                            <td class="text-center">{{ $row->invoices }}</td>
                            <td class="text-center">{{ $fmt($row->qty) }}</td>
                            <td class="fw-bold text-end">${{ number_format((float) $row->grand_total, 2) }}</td>
                            <td class="text-success fw-bold text-end">${{ number_format((float) $row->paid, 2) }}</td>
                            <td class="text-danger fw-bold text-end">${{ number_format((float) $row->balance, 2) }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-muted py-4 text-center">No customers found for this filter.</td>
                        </tr>
                    @endforelse
                </tbody>
                @if ($customers->count())
                    <tfoot class="table-light fw-bold">
                        <tr>
                            <td colspan="2" class="text-uppercase ps-3 text-end">Total (all filtered):</td>
                            <td class="text-center">{{ number_format($totals['invoices']) }}</td>
                            <td class="text-center">{{ $fmt($totals['qty']) }}</td>
                            <td class="text-end">${{ number_format($totals['grand_total'], 2) }}</td>
                            <td class="text-success text-end">${{ number_format($totals['paid'], 2) }}</td>
                            <td class="text-danger text-end">${{ number_format($totals['balance'], 2) }}</td>
                        </tr>
                    </tfoot>
                @endif
            </table>
        </div>

        @if ($customers->hasPages())
            <div class="card-footer border-top-0 d-print-none bg-white py-3">
                <div class="d-flex justify-content-between align-items-center">
                    <div class="small text-muted">
                        Showing {{ $customers->firstItem() }} to {{ $customers->lastItem() }} of {{ $customers->total() }} results
                    </div>
                    <div>{{ $customers->appends(request()->query())->links('pagination::bootstrap-4') }}</div>
                </div>
            </div>
        @endif
    </div>

    {{-- ONE popup: first the customer's invoice list, then the invoice itself --}}
    <div class="modal fade" id="customerModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-xl modal-dialog-scrollable">
            <div class="modal-content rounded-4 border-0 shadow">
                <div class="modal-header d-print-none">
                    <h5 class="modal-title fw-bold" id="customerModalTitle"></h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body" id="customerModalBody"></div>
                <div class="modal-footer border-top-0 d-print-none">
                    <button type="button" class="btn btn-outline-secondary d-none" id="customerModalBack">
                        <i class="fa-solid fa-arrow-left me-1"></i> Back to invoices
                    </button>
                    <a href="#" id="customerModalFull" class="btn btn-outline-secondary">
                        <i class="fa-solid fa-up-right-from-square me-1"></i> Open full page
                    </a>
                    <button type="button" class="btn btn-primary" onclick="window.print()">
                        <i class="fa-solid fa-print me-1"></i> Print
                    </button>
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const modalEl = document.getElementById('customerModal');
            document.body.appendChild(modalEl); // top level of the page, so printing can hide everything else
            const modal = new bootstrap.Modal(modalEl);
            const body = document.getElementById('customerModalBody');
            const title = document.getElementById('customerModalTitle');
            const fullLink = document.getElementById('customerModalFull');
            const backBtn = document.getElementById('customerModalBack');

            const spinner = '<div class="text-center py-5"><div class="spinner-border text-primary"></div></div>';
            const failed = '<div class="alert alert-danger mb-0">Could not load. Try "Open full page".</div>';

            let listHtml = ''; // the customer's invoice list, kept so "Back" can restore it
            let listUrl = '';
            let token = 0; // ignores an old answer if you click something else quickly

            function fetchPart(url, id) {
                return fetch(url)
                    .then((r) => {
                        if (!r.ok) throw new Error('HTTP ' + r.status);
                        return r.text();
                    })
                    .then((html) => {
                        const el = new DOMParser().parseFromString(html, 'text/html').getElementById(id);
                        if (!el) throw new Error(id + ' not found');
                        return el;
                    });
            }

            // the customer's invoice list
            function loadList(url) {
                const t = ++token;
                body.innerHTML = spinner;
                backBtn.classList.add('d-none');
                fullLink.href = url;

                fetchPart(url, 'customer-area')
                    .then((area) => {
                        if (t !== token) return;
                        area.querySelectorAll('[data-modal-hide]').forEach((el) => el.remove());
                        body.innerHTML = area.outerHTML;
                        listHtml = body.innerHTML;
                        listUrl = url;
                    })
                    .catch(() => {
                        if (t === token) body.innerHTML = failed;
                    });
            }

            // click a customer name
            document.addEventListener('click', function (e) {
                const link = e.target.closest('.view-customer-btn');
                if (!link) return;
                e.preventDefault();
                title.textContent = link.dataset.name;
                modal.show();
                loadList(link.dataset.url);
            });

            // inside the popup: paging of the invoice list, and opening one invoice
            body.addEventListener('click', function (e) {
                const page = e.target.closest('.pagination a');
                if (page) {
                    e.preventDefault();
                    loadList(page.href);
                    return;
                }

                const inv = e.target.closest('.view-sale-btn');
                if (inv) {
                    e.preventDefault();
                    const t = ++token;
                    body.innerHTML = spinner;
                    backBtn.classList.remove('d-none');
                    fullLink.href = inv.dataset.url;

                    fetchPart(inv.dataset.url, 'invoice-area')
                        .then((el) => {
                            if (t === token) body.innerHTML = el.outerHTML;
                        })
                        .catch(() => {
                            if (t === token) body.innerHTML = failed;
                        });
                }
            });

            // back from an invoice to the list
            backBtn.addEventListener('click', function () {
                token++;
                body.innerHTML = listHtml;
                backBtn.classList.add('d-none');
                fullLink.href = listUrl;
            });
        });

        function changePerPage(value) {
            const url = new URL(window.location.href);
            url.searchParams.set('per_page', value);
            url.searchParams.set('page', 1);
            window.location.href = url.toString();
        }
    </script>
@endsection
