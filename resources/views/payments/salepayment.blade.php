@extends('layouts.app')

@section('title', 'Sale Payments - Store Manager')

@section('content')
    @php
        $selectedMethods = array_filter((array) request('method', []));
    @endphp
    @push('styles')
        <style>
            /* multi-select (same look as the Payment Status filter on Sales) */
            .method-field .select2-container--default .select2-selection--multiple {
                display: flex !important;
                flex-wrap: wrap;
                align-items: center !important;
                min-height: 38px !important;
                padding: 0 6px !important;
                border: 1px solid #ced4da;
            }
            .method-field .select2-container--default .select2-selection--multiple .select2-selection__rendered {
                display: contents !important;
            }
            .method-field .select2-container--default .select2-selection--multiple .select2-selection__choice {
                background-color: #efe3a6;
                border: 0;
                color: #212529;
                padding-left: 22px;
                padding-top: 5px;
                padding-bottom: 5px;
                margin: 2px 5px 2px 0;
            }
            .method-field .select2-container--default .select2-selection--multiple .select2-selection__choice__remove {
                border: 0;
                color: #888;
                font-weight: bold;
                margin-top: 5px;
            }
            .method-field
                .select2-container--default
                .select2-selection--multiple
                .select2-selection__choice__remove:hover {
                background-color: transparent;
                color: #333;
            }
            .method-field .select2-container--default .select2-search--inline {
                flex: 1 1 80px;
                min-width: 80px;
                margin: 0;
            }
            .method-field .select2-container--default .select2-search--inline .select2-search__field {
                width: 100% !important;
                margin: 0 !important;
                height: 28px !important;
                line-height: 28px !important;
                font-family: inherit !important;
                font-size: 1rem !important;
                position: relative;
                top: 4px;
            }
            .select2-container--default .select2-dropdown.method-dropdown {
                border-color: #ced4da;
            }
            .select2-container--default .method-dropdown .select2-results__option--selected {
                display: none;
            }
            .select2-container--default
                .method-dropdown
                .select2-results__option--highlighted.select2-results__option--selectable {
                background-color: #5588c4;
                color: #fff;
            }
        </style>
    @endpush

    <div id="jsAlertContainer"></div>

    <div class="card mb-3 border-0 shadow-sm" style="border-radius: 0.5rem">
        <div class="card-header d-flex justify-content-between align-items-center">
            <div>
                <h3 class="fw-bold text-dark mb-0">Sale Payments</h3>
                <span class="text-muted small">All payments received from sales. You can download the table as Excel.</span>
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
                            <a href="javascript:void(0)" id="exportExcelBtn" class="dropdown-item">
                                <i class="fa-solid fa-file-lines me-2"></i>Export To Excel File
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

        <div
            class="collapse {{ request()->hasAny(['customer_id','reference_no','method','start_date','end_date']) ? 'show' : '' }}"
            id="filterPanel"
        >
            <div class="card-body">
                <form action="{{ route('sale-payments.index') }}" method="get">
                    <div class="row g-3 mb-3">
                        <div class="col-md-4">
                            <label class="form-label fw-semibold">Customer</label>
                            <select name="customer_id" class="form-select js-example-basic-single form-control">
                                <option value="">Select Customer</option>
                                @foreach ($customers as $customer)
                                    <option
                                        value="{{ $customer->id }}"
                                        {{ request('customer_id') == $customer->id ? 'selected' : '' }}
                                    >
                                        {{ $customer->name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-semibold">Sale Reference No</label>
                            <select name="reference_no" class="form-select js-example-basic-single">
                                <option value="">Select Reference No</option>
                                @foreach ($sales as $s)
                                    <option
                                        value="{{ $s->reference_no }}"
                                        {{ request('reference_no') == $s->reference_no ? 'selected' : '' }}
                                    >
                                        {{ $s->reference_no }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-4 method-field">
                            <label class="form-label fw-semibold">Method</label>
                            <select id="method" name="method[]" multiple="multiple">
                                @foreach ($methods as $value => $label)
                                    <option
                                        value="{{ $value }}"
                                        {{ in_array($value, $selectedMethods) ? 'selected' : '' }}
                                    >
                                        {{ $label }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div class="row g-3">
                        <div class="col-md-4">
                            <label class="form-label fw-semibold">Start Date</label>
                            <input
                                type="datetime-local"
                                name="start_date"
                                class="form-control"
                                value="{{ request('start_date') }}"
                            />
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-semibold">End Date</label>
                            <input
                                type="datetime-local"
                                name="end_date"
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
                            href="{{ route('sale-payments.index', ['per_page' => request('per_page', 10)]) }}"
                            class="btn btn-outline-secondary"
                        >
                            <i class="fa-solid fa-rotate-left me-1"></i> Reset
                        </a>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Stats Cards -->
    <div class="row g-3 mb-3">
        <div class="col-md-3">
            <div class="card border-0 p-3 shadow-sm">
                <small class="text-muted fw-bold">Total Payments</small>
                <h4 class="fw-bold text-dark mb-0">{{ $stats['total_payments'] }}</h4>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card border-0 p-3 shadow-sm">
                <small class="text-muted fw-bold">Total Received</small>
                <h4 class="fw-bold text-success mb-0">${{ number_format($stats['total_received'], 2) }}</h4>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card border-0 p-3 shadow-sm">
                <small class="text-muted fw-bold">Average Payment</small>
                <h4 class="fw-bold text-primary mb-0">${{ number_format($stats['average'], 2) }}</h4>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card border-0 p-3 shadow-sm">
                <small class="text-muted fw-bold">Sales Paid</small>
                <h4 class="fw-bold text-dark mb-0">{{ $stats['sales_count'] }}</h4>
            </div>
        </div>
    </div>

    {{-- ONE card: search bar on top, table below --}}
    <div class="card border-0 shadow-sm">
        <div class="card-body border-bottom">
            <div class="row align-items-center justify-content-between g-2">
                <div class="d-flex align-items-center col-auto gap-2">
                    <label for="perPageSelect" class="fw-semibold text-secondary small mb-0">Show</label>
                    <select
                        id="perPageSelect"
                        class="form-select form-select-sm"
                        style="width: 80px"
                        onchange="changePerPage(this.value)"
                    >
                        @foreach (['10', '25', '50', '100', 'all'] as $n)
                            <option value="{{ $n }}" {{ request('per_page', '10') == $n ? 'selected' : '' }}>
                                {{ $n === 'all' ? 'All' : $n }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="col-md-4">
                    <form id="autoSearchForm" action="{{ route('sale-payments.index') }}" method="GET" class="m-0">
                        <div class="input-group">
                            <span class="input-group-text border-end-0 bg-white">
                                <i class="fa-solid fa-magnifying-glass text-muted"></i>
                            </span>
                            <input
                                type="text"
                                name="search"
                                id="liveSearchInput"
                                class="form-control border-start-0 ps-0"
                                placeholder="Search receipt, sale ref, customer, note..."
                                value="{{ request('search') }}"
                                autocomplete="off"
                            />
                        </div>
                    </form>
                </div>
            </div>
        </div>

        {{-- listWrap = the part that the live search refreshes --}}
        <div id="listWrap">
            <div class="table-responsive">
                <table class="table-hover mb-0 table align-middle">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-3"><input type="checkbox" id="selectAll" class="form-check-input" /></th>
                            <th>NO</th>
                            <th>Date</th>
                            <th>Receipt No</th>
                            <th>Sale Ref</th>
                            <th>Customer</th>
                            <th>Method</th>
                            <th>Note</th>
                            <th class="text-end">Amount</th>
                            <th class="text-center">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($payments as $payment)
                            <tr>
                                <td class="ps-3">
                                    <input
                                        class="form-check-input payments-checkbox"
                                        type="checkbox"
                                        name="selected_sale_payments[]"
                                        value="{{ $payment->id }}"
                                    />
                                </td>
                                <td class="text-muted fw-bold">{{ $payments->firstItem() + $loop->index }}</td>
                                <td style="width: 10%">
                                    {{ $payment->date ? $payment->date->format('d/m/Y H:i') : '' }}
                                </td>
                                <td class="fw-bold">{{ $payment->reference_no ?: '-' }}</td>
                                <td>
                                    @if ($payment->sale)
                                        <a
                                            href="{{ route('sales.show', $payment->sale->id) }}"
                                            class="view-sale-btn fw-bold text-primary text-decoration-none"
                                            data-url="{{ route('sales.show', $payment->sale->id) }}"
                                        >
                                            <i class="fa-solid fa-receipt"></i> {{ $payment->sale->reference_no }}
                                        </a>
                                    @else
                                        N/A
                                    @endif
                                </td>
                                <td>{{ $payment->sale->customer->name ?? 'N/A' }}</td>
                                <td>{{ $methods[$payment->paid_by] ?? ucfirst($payment->paid_by ?: 'N/A') }}</td>
                                <td>{{ $payment->note ?: '-' }}</td>
                                <td class="text-success fw-bold text-end">${{ number_format($payment->amount, 2) }}</td>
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
                                            @if ($payment->sale)
                                                <li>
                                                    <a
                                                        href="{{ route('sales.payments', $payment->sale->id) }}"
                                                        class="dropdown-item"
                                                    >
                                                        <i class="fa-solid fa-money-bill-wave me-2"></i> Sale Payments
                                                    </a>
                                                </li>
                                                <li><hr class="dropdown-divider" /></li>
                                                <li>
                                                    <button
                                                        type="button"
                                                        class="dropdown-item text-danger"
                                                        onclick="confirmDelete({{ $payment->sale->id }}, {{ $payment->id }}, '{{ $payment->reference_no }}', '{{ number_format($payment->amount, 2) }}')"
                                                    >
                                                        <i class="fa-solid fa-trash me-2"></i> Delete Payment
                                                    </button>
                                                </li>
                                            @endif
                                        </ul>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="10" class="text-muted py-4 text-center">No payments found.</td>
                            </tr>
                        @endforelse
                    </tbody>
                    @if ($payments->count())
                        <tfoot class="table-light fw-bold">
                            <tr>
                                <td colspan="8" class="text-uppercase text-end">Total (all filtered):</td>
                                <td class="text-success text-end">${{ number_format($stats['total_received'], 2) }}</td>
                                <td></td>
                            </tr>
                        </tfoot>
                    @endif
                </table>
            </div>

            @if ($payments->hasPages())
                <div class="card-footer border-top-0 bg-white py-3">
                    <div class="d-flex justify-content-between align-items-center">
                        <div class="small text-muted">
                            Showing {{ $payments->firstItem() }} to {{ $payments->lastItem() }} of {{ $payments->total() }} results
                        </div>
                        <div>{{ $payments->appends(request()->query())->links('pagination::bootstrap-4') }}</div>
                    </div>
                </div>
            @endif
        </div>
        {{-- end of listWrap --}}
    </div>

    <!-- Delete Confirmation Modal -->
    <div class="modal fade" id="deleteConfirmModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content rounded-4 border-0 shadow">
                <div class="modal-body p-4 text-center">
                    <i class="fa-solid fa-triangle-exclamation text-danger fs-1 mb-3"></i>
                    <h4 class="fw-bold text-dark">Are you sure?</h4>
                    <p class="text-muted mb-4">
                        You want to delete payment <strong id="deletePaymentName" class="text-dark"></strong>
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

    {{-- invoice popup (same as the Sales page) --}}
    <div class="modal fade" id="saleDetailModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg modal-dialog-scrollable">
            <div class="modal-content rounded-4 border-0 shadow">
                <div class="modal-header border-bottom-0">
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body pt-0" id="saleModalBody"></div>
                <div class="modal-footer border-top-0">
                    <a href="#" id="saleModalFull" class="btn btn-outline-secondary">
                        <i class="fa-solid fa-up-right-from-square me-1"></i> Open full page
                    </a>
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>

    <script>
        $(document).ready(function () {
            $('#method').select2({
                theme: 'default',
                width: '100%',
                closeOnSelect: false,
                placeholder: 'Select method',
                dropdownCssClass: 'method-dropdown',
            });
        });

        document.addEventListener('DOMContentLoaded', function () {
            const searchInput = document.getElementById('liveSearchInput');
            const searchForm = document.getElementById('autoSearchForm');
            const listWrap = document.getElementById('listWrap');
            const exportBtn = document.getElementById('exportExcelBtn');
            let timer = null;

            // live search: load the URL in the background and replace only the table
            function loadList(url) {
                fetch(url)
                    .then((response) => response.text())
                    .then((html) => {
                        const newPage = new DOMParser().parseFromString(html, 'text/html');
                        const newList = newPage.getElementById('listWrap');
                        if (!newList) {
                            window.location.href = url;
                            return;
                        }
                        listWrap.innerHTML = newList.innerHTML;
                        history.replaceState({}, '', url);
                    });
            }

            function searchNow() {
                const url = new URL(window.location.href);
                url.searchParams.set('search', searchInput.value.trim());
                url.searchParams.delete('page');
                loadList(url);
            }

            searchInput.addEventListener('input', function () {
                clearTimeout(timer);
                timer = setTimeout(searchNow, 300);
            });
            searchForm.addEventListener('submit', function (e) {
                e.preventDefault();
                searchNow();
            });
            listWrap.addEventListener('click', function (e) {
                const link = e.target.closest('.pagination a');
                if (!link) return;
                e.preventDefault();
                loadList(link.href);
            });

            // select all: listens on the whole page, so it still works after live search
            document.addEventListener('change', function (e) {
                if (e.target.id === 'selectAll') {
                    document.querySelectorAll('.payments-checkbox').forEach((cb) => (cb.checked = e.target.checked));
                }
                if (e.target.classList.contains('payments-checkbox')) {
                    const all = document.querySelectorAll('.payments-checkbox');
                    const checked = document.querySelectorAll('.payments-checkbox:checked');
                    const sa = document.getElementById('selectAll');
                    if (sa) sa.checked = all.length > 0 && all.length === checked.length;
                }
            });

            // export (reads the checkboxes NOW, not at page load)
            if (exportBtn) {
                exportBtn.addEventListener('click', function () {
                    const selected = Array.from(document.querySelectorAll('.payments-checkbox:checked')).map(
                        (cb) => cb.value,
                    );

                    if (selected.length === 0) {
                        const container = document.getElementById('jsAlertContainer');
                        container.innerHTML = `
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        <i class="fa-solid fa-triangle-exclamation me-2"></i>Please select at least one payment to export.
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                `;
                        container.scrollIntoView({ behavior: 'smooth', block: 'center' });
                        return;
                    }

                    window.location.href = "{{ route('SalePayment.export') }}?ids=" + selected.join(',');
                });
            }

            // invoice popup
            const saleModalEl = document.getElementById('saleDetailModal');
            document.body.appendChild(saleModalEl);
            const saleModal = new bootstrap.Modal(saleModalEl);
            const saleModalBody = document.getElementById('saleModalBody');
            const saleModalFull = document.getElementById('saleModalFull');
            let lastClick = 0;

            document.addEventListener('click', function (e) {
                const link = e.target.closest('.view-sale-btn');
                if (!link) return;
                e.preventDefault();

                const thisClick = ++lastClick;
                saleModalFull.href = link.dataset.url;
                saleModalBody.innerHTML =
                    '<div class="text-center py-5"><div class="spinner-border text-primary"></div></div>';
                saleModal.show();

                fetch(link.dataset.url)
                    .then((response) => {
                        if (!response.ok) throw new Error('HTTP ' + response.status);
                        return response.text();
                    })
                    .then((html) => {
                        if (thisClick !== lastClick) return;
                        const page = new DOMParser().parseFromString(html, 'text/html');
                        const invoice = page.getElementById('invoice-area');
                        if (!invoice) throw new Error('invoice-area not found');
                        saleModalBody.innerHTML = invoice.outerHTML;
                    })
                    .catch(() => {
                        if (thisClick !== lastClick) return;
                        saleModalBody.innerHTML =
                            '<div class="alert alert-danger mb-0">Could not load the invoice. Try "Open full page".</div>';
                    });
            });
        });

        function changePerPage(value) {
            const url = new URL(window.location.href);
            url.searchParams.set('per_page', value);
            url.searchParams.set('page', 1);
            window.location.href = url.toString();
        }

        function confirmDelete(saleId, paymentId, ref, amount) {
            document.getElementById('deletePaymentName').textContent = '"' + ref + '" ($' + amount + ')';
            document.getElementById('singleDeleteForm').action = '/sales/' + saleId + '/payments/' + paymentId;
            new bootstrap.Modal(document.getElementById('deleteConfirmModal')).show();
        }
    </script>
@endsection
