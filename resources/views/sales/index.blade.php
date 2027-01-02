@extends('layouts.app')

@section('title', 'Sales Management - Store Manager')

@section('content')
    @push('styles')
        <style>
            /* ===== the box: ONE wrapping row, content centred vertically ===== */
            .payment-field .select2-container--default .select2-selection--multiple {
                display: flex !important;
                flex-wrap: wrap;
                align-items: center !important;
                min-height: 38px !important;
                padding: 0 6px !important;
                border: 1px solid #ced4da;
            }

            /* the <ul> that holds the tags disappears as a box,
                                                                                       so the tags and the typing field sit side by side in the row */
            .payment-field .select2-container--default .select2-selection--multiple .select2-selection__rendered {
                display: contents !important;
            }

            /* ===== the tag: flat pale yellow, small grey x on the left ===== */
            .payment-field .select2-container--default .select2-selection--multiple .select2-selection__choice {
                background-color: #efe3a6;
                border: 0;
                color: #212529;
                padding-left: 22px;
                padding-top: 5px;
                padding-bottom: 5px;
                margin: 2px 5px 2px 0;
            }

            .payment-field .select2-container--default .select2-selection--multiple .select2-selection__choice__remove {
                border: 0;
                color: #888;
                font-weight: bold;
                margin-top: 5px;
            }

            .payment-field .select2-container--default .select2-selection--multiple .select2-selection__choice__remove:hover {
                background-color: transparent;
                color: #333;
            }

            /* ===== the placeholder / cursor: takes the free space after the tags ===== */
            .payment-field .select2-container--default .select2-search--inline {
                flex: 1 1 80px;
                min-width: 80px;
                margin: 0;
            }

            .payment-field .select2-container--default .select2-search--inline .select2-search__field {
                width: 100% !important;
                margin: 0 !important;
                height: 28px !important;
                line-height: 28px !important;
                font-family: inherit !important;
                font-size: 1rem !important;
                text-align: left;
            }

            /* ===== the list: only unchosen options, steel-blue row ===== */
            .select2-container--default .select2-dropdown.payment-dropdown {
                border-color: #ced4da;
            }

            .select2-container--default .payment-dropdown .select2-results__option--selected {
                display: none;
            }

            .select2-container--default .payment-dropdown .select2-results__option--highlighted.select2-results__option--selectable {
                background-color: #5588c4;
                color: #fff;
            }

            /* nudge the placeholder / cursor DOWN. Change the number until it looks centred */
            .payment-field .select2-container--default .select2-search--inline .select2-search__field {
                position: relative;
                top: 4px;
            }

            /* ===== printing from the popup: print ONLY the invoice ===== */
            /* ===== invoice popup ===== */
            #saleModalBody #invoice-area {
                box-shadow: none !important;
            }

            #saleModalBody #return-area {
                box-shadow: none !important;
            }

            /* ===== printing from the popup: print ONLY the invoice ===== */
            @media print {
                body>*:not(#saleDetailModal) {
                    display: none !important;
                }

                .modal-backdrop {
                    display: none !important;
                }

                /* the page background is grey, so make the printed page white */
                html,
                body {
                    background: #fff !important;
                    height: auto !important;
                    min-height: 0 !important;
                }

                #saleDetailModal {
                    position: static !important;
                    display: block !important;
                    overflow: visible !important;
                }

                #saleDetailModal .modal-dialog {
                    max-width: 100% !important;
                    margin: 0 !important;
                    height: auto !important;
                    min-height: 0 !important;
                }

                #saleDetailModal .modal-content {
                    border: 0 !important;
                    border-radius: 0 !important;
                    box-shadow: none !important;
                    background: #fff !important;
                }

                #saleModalBody #invoice-area {
                    border-radius: 0 !important;
                }

                #saleDetailModal .modal-body {
                    overflow: visible !important;
                    padding: 0 !important;
                }

                .d-print-none {
                    display: none !important;
                }

                * {
                    -webkit-print-color-adjust: exact;
                    print-color-adjust: exact;
                }

                @page {
                    size: A4;
                    margin: 0;
                }
            }
        </style>
    @endpush

    @php
        $selectedPayments = (array) request('payment_status', []);

        $sumTotal =
            $sales->sum(fn($s) => (float) ($s->total ?? 0)) -
            $sales->sum(fn($s) => (float) $s->returns->sum('subtotal'));
        $sumShipping = $sales->sum(fn($s) => (float) ($s->shipping ?? 0));
        $sumGrandtotal = $sales->sum(fn($s) => (float) ($s->grand_total ?? 0));
        $sumPaid = $sales->sum(fn($s) => (float) ($s->paid ?? 0));
        $sumBalance = $sales->sum(fn($s) => (float) ($s->balance ?? 0));
    @endphp

    <div id="jsAlertContainer"></div>
    @if (session('error'))
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <i class="fa-solid fa-triangle-exclamation me-2"></i>{{ session('error') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif
    <div class="card mb-3 border-0 shadow-sm" style="border-radius: 0.5rem">
        <div class="card-header d-flex justify-content-between align-items-center">
            <div>
                <h3 class="fw-bold text-dark mb-0">Sales Overview</h3>
                <span class="text-muted small">You can download the table as excel & You can import data using excel
                    file.</span>
            </div>
            <div class="d-flex align-items-center gap-3">
                <div class="dropdown">
                    <button class="btn btn-outline-secondary btn-sm dropdown-toggle" type="button"
                        data-bs-toggle="dropdown">
                        <i class="fa-solid fa-bolt me-1"></i> Actions
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end">
                        <li>
                            <a href="{{ route('sales.create') }}" class="dropdown-item"><i
                                    class="fa-solid fa-plus me-1"></i> Add Sale</a>
                        </li>
                        <li>
                            <a href="javascript:void(0)" id="exportExcelBtn" class="dropdown-item"><i
                                    class="fa-solid fa-file-lines me-2"></i>Export To Excel File</a>
                        </li>
                        {{-- <li><button type="button" class="dropdown-item" data-bs-toggle="modal" data-bs-target="#importExcelModal"><i class="fa-solid fa-file-arrow-down me-2"></i>Import From Excel File</button></li> --}}
                    </ul>
                </div>
                <button type="button" class="menu-toggle btn btn-outline-secondary btn-sm" data-bs-toggle="collapse"
                    data-bs-target="#filterPanel">
                    <i class="fa-solid fa-sliders me-1"></i>
                    <i class="bi bi-chevron-down chevron"></i>
                </button>
            </div>
        </div>
        <div class="collapse" id="filterPanel">
            <div class="card-body">
                <form action="{{ route('sales.index') }}" method="get">
                    <div class="row g-3 mb-3">
                        <div class="col-md-4">
                            <label for="customer_id" class="form-label fw-semibold">Customer</label>
                            <select name="customer_id" class="form-select js-example-basic-single form-control">
                                <option value="">Select Customer</option>
                                @foreach ($customers as $customer)
                                    <option value="{{ $customer->id }}"
                                        {{ request('customer_id') == $customer->id ? 'selected' : '' }}>
                                        {{ $customer->name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label for="reference_no" class="form-label fw-semibold">Reference No</label>
                            <select name="reference_no" class="form-select js-example-basic-single">
                                <option value="">Select Reference No</option>
                                @foreach ($sales as $sale)
                                    <option value="{{ $sale->reference_no }}"
                                        {{ request('reference_no') == $sale->reference_no ? 'selected' : '' }}>
                                        {{ $sale->reference_no }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="col-md-4 payment-field">
                            <label for="payment_status" class="form-label fw-semibold">Payment Status</label>
                            <select id="payment_status" name="payment_status[]" multiple="multiple">
                                @foreach (['pending' => 'Pending', 'partial' => 'Partial', 'paid' => 'Paid'] as $value => $label)
                                    <option value="{{ $value }}"
                                        {{ in_array($value, $selectedPayments) ? 'selected' : '' }}>
                                        {{ $label }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    {{-- end of the filter row (this closing tag was missing before) --}}
                    <div class="row g-3">
                        <div class="col-md-4">
                            <label class="form-label fw-semibold">Branch</label>
                            <select name="branch_id" class="form-select js-example-basic-single">
                                <option value="">Select Branch</option>
                                @foreach ($branches as $branch)
                                    <option value="{{ $branch->id }}"
                                        {{ request('branch_id') == $branch->id ? 'selected' : '' }}>
                                        {{ $branch->name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        @if ($creators->isNotEmpty())
                            <div class="col-md-4">
                                <label class="form-label fw-semibold">Created by</label>
                                <select name="user_id" class="form-select js-example-basic-single">
                                    <option value="">Select user</option>
                                    @foreach ($creators as $creator)
                                        <option value="{{ $creator->id }}"
                                            {{ request('user_id') == $creator->id ? 'selected' : '' }}>
                                            {{ $creator->name }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                        @endif
                        <div class="col-md-4">
                            <label class="form-label fw-semibold">Start Date</label>
                            <input type="datetime-local" name="start_date" id="startDate" class="form-control"
                                value="{{ request('start_date') }}" />
                        </div>

                        <div class="col-md-4">
                            <label class="form-label fw-semibold">End Date</label>
                            <input type="datetime-local" name="end_date" id="endDate" class="form-control"
                                value="{{ request('end_date') }}" />
                        </div>
                    </div>
                    <div class="d-flex mt-4 gap-2">
                        <button type="submit" class="btn btn-primary">
                            <i class="fa-solid fa-magnifying-glass me-1"></i> Submit
                        </button>
                        <a href="{{ route('sales.index', ['per_page' => request('per_page', 10)]) }}"
                            class="btn btn-outline-secondary">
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
                <small class="text-muted fw-bold">Total Sales</small>
                <h4 class="fw-bold text-dark mb-0">{{ $stats['total_sales'] ?? count($sales) }}</h4>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card border-0 p-3 shadow-sm">
                <small class="text-muted fw-bold">Grand Total</small>
                <h4 class="fw-bold text-primary mb-0">${{ number_format($stats['grand_total'] ?? 0, 2) }}</h4>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card border-0 p-3 shadow-sm">
                <small class="text-muted fw-bold">Total Paid</small>
                <h4 class="fw-bold text-success mb-0">${{ number_format($stats['total_paid'] ?? 0, 2) }}</h4>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card border-0 p-3 shadow-sm">
                <small class="text-muted fw-bold">Total Balance</small>
                <h4 class="fw-bold text-danger mb-0">${{ number_format($stats['total_balance'] ?? 0, 2) }}</h4>
            </div>
        </div>
    </div>

    {{-- ONE card: search bar on top, table below --}}
    <div class="card border-0 shadow-sm">
        <div class="card-body border-bottom">
            <div class="row align-items-center justify-content-between g-2">
                <!-- Show Per Page Dropdown -->
                <div class="d-flex align-items-center col-auto gap-2">
                    <label for="perPageSelect" class="fw-semibold text-secondary small mb-0">Show</label>
                    <select id="perPageSelect" class="form-select form-select-sm" style="width: 80px"
                        onchange="changePerPage(this.value)">
                        <option value="10" {{ request('per_page', '10') == '10' ? 'selected' : '' }}>10</option>
                        <option value="25" {{ request('per_page') == '25' ? 'selected' : '' }}>25</option>
                        <option value="50" {{ request('per_page') == '50' ? 'selected' : '' }}>50</option>
                        <option value="100" {{ request('per_page') == '100' ? 'selected' : '' }}>100</option>
                        <option value="all" {{ request('per_page') == 'all' ? 'selected' : '' }}>All</option>
                    </select>
                </div>

                <!-- Automatic Search Form (the action must be the SALES page, not products) -->
                <div class="col-md-4">
                    <form id="autoSearchForm" action="{{ route('sales.index') }}" method="GET" class="m-0">
                        <input type="hidden" name="per_page" value="{{ request('per_page', 10) }}" />
                        <div class="input-group">
                            <span class="input-group-text border-end-0 bg-white">
                                <i class="fa-solid fa-magnifying-glass text-muted"></i>
                            </span>
                            <input type="text" name="search" id="liveSearchInput"
                                class="form-control border-start-0 ps-0"
                                placeholder="Search reference no, date, payment status..."
                                value="{{ request('search') }}" autocomplete="off" />
                        </div>
                    </form>
                </div>
            </div>
        </div>

        {{-- listWrap = the part that the live search refreshes (the search box is OUTSIDE of it) --}}
        <div id="listWrap">
            <div class="table-responsive">
                <table class="table-hover mb-0 table align-middle">
                    <thead class="table-light align-middle">
                        <tr>
                            <th class="ps-3"><input type="checkbox" id="selectAll" class="form-check-input" /></th>
                            <th>Reference</th>
                            <th>Branch</th>
                            <th>Created By</th>
                            <th>Date</th>
                            <th>Customer</th>
                            <th>Total</th>
                            <th>Shipping</th>
                            <th>Discount</th>
                            <th>Grand Total</th>
                            <th>Paid</th>
                            <th>Balance</th>
                            <th>Payment Status</th>
                            <th>Sale Status</th>
                            <th class="text-center">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($sales as $sale)
                            @php
                                // the invoice as it was SOLD. Its returns are listed right under it with a minus.
                                $origGrand = (float) $sale->grand_total + (float) $sale->returns->sum('total');
                                $origPaid =
                                    (float) ($sale->getRawOriginal('paid') ?? 0) +
                                    (float) $sale->returns->sum('refund_amount');
                                $origBalance = $origGrand - $origPaid;
                                $saleStatus = $sale->sale_status ?: 'completed';
                            @endphp
                            <tr>
                                <td class="ps-3">
                                    <input class="form-check-input sale-checkbox" type="checkbox" name="selected_sales[]"
                                        value="{{ $sale->id }}" />
                                </td>
                                <!-- Reference: opens the invoice POPUP. The href is only a fallback if JavaScript fails -->
                                <td style="width: 500px">
                                    <a href="{{ route('sales.show', $sale->id) }}"
                                        class="view-sale-btn fw-bold text-primary text-decoration-none"
                                        data-url="{{ route('sales.show', $sale->id) }}"
                                        data-ref="{{ $sale->reference_no }}">
                                        <i class="fa-solid fa-receipt"></i> {{ $sale->reference_no }}
                                    </a>
                                </td>
                                <td>{{ $sale->branch->name ?? 'N/A' }}</td>
                                <td>{{ $sale->user->name ?? 'N/A' }}</td>
                                <td style="width: 10%">
                                    {{ $sale->date ? \Carbon\Carbon::parse($sale->date)->format('d-m-Y H:i') : '' }}
                                </td>
                                <td>{{ $sale->customer->name ?? 'N/A' }}</td>
                                <td>${{ number_format($sale->total ?? 0, 2) }}</td>
                                <td>
                                    @if ($sale->shipping > 0)
                                        ${{ number_format($sale->shipping, 2) }}
                                    @else
                                        Free
                                    @endif
                                </td>
                                <td>
                                    @php
                                        $discPercent = (float) ($sale->discount_percent ?? 0);
                                        $discDollar = (float) ($sale->discount_dollar ?? 0);
                                    @endphp
                                    @if ($discPercent > 0)
                                        {{ $discPercent }}%
                                    @elseif ($discDollar > 0)
                                        ${{ number_format($discDollar, 2) }}
                                    @else
                                        N/A
                                    @endif
                                </td>
                                <td class="fw-bold">${{ number_format($origGrand, 2) }}</td>
                                <td class="text-success fw-bold">${{ number_format($origPaid, 2) }}</td>
                                <td class="text-danger fw-bold">${{ number_format($origBalance, 2) }}</td>
                                <td>
                                    <span
                                        class="badge {{ strtolower($sale->payment_status) == 'paid' ? 'bg-success' : (strtolower($sale->payment_status) == 'partial' ? 'bg-warning' : 'bg-danger') }}">
                                        {{ $sale->payment_status }}
                                    </span>
                                </td>
                                <td>
                                    <span
                                        class="badge {{ $saleStatus === 'returned' ? 'bg-secondary' : ($saleStatus === 'partial_return' ? 'bg-warning text-dark' : 'bg-success') }}">
                                        {{ $saleStatus === 'partial_return' ? 'Partial return' : ucfirst($saleStatus) }}
                                    </span>
                                </td>
                                <td class="text-center">
                                    <div class="dropdown">
                                        <button class="btn btn-sm btn-outline-secondary dropdown-toggle px-3"
                                            type="button" data-bs-toggle="dropdown">
                                            Action
                                        </button>
                                        <ul class="dropdown-menu dropdown-menu-end">
                                            <li>
                                                <a href="{{ route('sales.show', $sale->id) }}"
                                                    class="dropdown-item view-sale-btn"
                                                    data-url="{{ route('sales.show', $sale->id) }}"
                                                    data-ref="{{ $sale->reference_no }}" title="View Invoice">
                                                    <i class="fa-solid fa-file-invoice"></i> View Invoice
                                                </a>
                                            </li>
                                            <li>
                                                <a href="{{ route('sales.payments', $sale->id) }}" class="dropdown-item">
                                                    <i class="fa-solid fa-money-bill-wave me-2"></i> Payments
                                                </a>
                                            </li>
                                            @if ($saleStatus !== 'returned')
                                                <li>
                                                    <a href="{{ route('sale-returns.create', ['sale_id' => $sale->id]) }}"
                                                        class="dropdown-item">
                                                        <i class="fa-solid fa-rotate-left me-2"></i> Return
                                                    </a>
                                                </li>
                                            @endif
                                            <li>
                                                <a href="{{ route('sales.edit', $sale->id) }}" class="dropdown-item">
                                                    <i class="fa-solid fa-pen-to-square me-2"></i> Edit Sale
                                                </a>
                                            </li>
                                            <li>
                                                <hr class="dropdown-divider" />
                                            </li>
                                            <li>
                                                <form action="{{ route('sales.destroy', $sale->id) }}" method="POST"
                                                    class="d-inline">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="button" class="dropdown-item text-danger"
                                                        onclick="confirmDelete({{ $sale->id }}, '{{ $sale->reference_no ?? 'Sale #' . $sale->id }}')">
                                                        <i class="fa-solid fa-trash"></i> Delete Sale
                                                    </button>
                                                </form>
                                            </li>
                                        </ul>
                                    </div>
                                </td>
                            </tr>

                            {{-- the returns of this invoice: product - and money - --}}
                            @foreach ($sale->returns as $ret)
                                @php
                                    $retGross = (float) ($ret->subtotal ?: $ret->total);
                                    $retNet = (float) $ret->total;
                                    $retRefund = (float) $ret->refund_amount;
                                @endphp
                                <tr class="table-hover">
                                    <td class="ps-3"></td>
                                    <td class="ps-4">
                                        <a href="{{ route('sale-returns.show', $ret->id) }}"
                                            class="view-sale-btn fw-bold text-danger text-decoration-none"
                                            data-url="{{ route('sale-returns.show', $ret->id) }}"
                                            data-area="return-area">
                                            <i class="fa-solid fa-rotate-left"></i> {{ $ret->reference_no }}
                                        </a>
                                    </td>
                                    <td>{{ $ret->branch->name ?? 'N/A' }}</td>
                                    <td></td>
                                    <td>{{ $ret->date ? $ret->date->format('d-m-Y h:i') : '' }}</td>
                                    <td>{{ $sale->customer->name ?? 'N/A' }}</td>
                                    <td class="text-danger">-${{ number_format($retGross, 2) }}</td>
                                    <td>-</td>
                                    <td>-</td>
                                    <td class="text-danger fw-bold">-${{ number_format($retNet, 2) }}</td>
                                    <td class="text-danger fw-bold">-${{ number_format($retRefund, 2) }}</td>
                                    <td class="text-danger fw-bold">-${{ number_format($retNet - $retRefund, 2) }}</td>
                                    <td></td>
                                    <td><span class="badge bg-danger">Return</span></td>
                                    <td class="text-center">
                                        <a href="{{ route('sale-returns.show', $ret->id) }}"
                                            class="btn btn-sm btn-outline-danger view-sale-btn px-3"
                                            data-url="{{ route('sale-returns.show', $ret->id) }}"
                                            data-area="return-area">View</a>
                                    </td>
                                </tr>
                            @endforeach
                        @empty
                            <tr>
                                <td colspan="14" class="text-muted py-4 text-center">No sales records found.</td>
                            </tr>
                        @endforelse
                    </tbody>
                    <tfoot class="table-light">
                        <tr>
                            <th class="ps-3"></th>
                            <th>Reference</th>
                            <th>Branch</th>
                            <th>Created By</th>
                            <th>Date</th>
                            <th>Customer</th>
                            <th>${{ number_format($sumTotal, 2) }}</th>
                            <th>${{ number_format($sumShipping, 2) }}</th>
                            <th>Discount</th>
                            <th>${{ number_format($sumGrandtotal, 2) }}</th>
                            <th>${{ number_format($sumPaid, 2) }}</th>
                            <th>${{ number_format($sumBalance, 2) }}</th>
                            <th>Payment Status</th>
                            <th>Sale Status</th>
                            <th class="text-center">Actions</th>
                        </tr>
                    </tfoot>
                </table>
            </div>
            {{-- bootstrap-4 view gives the links the class "pagination", which the live search needs --}}
            @if ($sales->hasPages())
                <div class="card-footer border-top-0 bg-white py-3">
                    <div class="d-flex justify-content-between align-items-center">
                        <div class="small text-muted">
                            Showing {{ $sales->firstItem() }} to {{ $sales->lastItem() }} of {{ $sales->total() }}
                            results
                        </div>
                        <div>{{ $sales->appends(request()->query())->links('pagination::bootstrap-4') }}</div>
                    </div>
                </div>
            @endif
        </div>
        {{-- end of listWrap --}}
    </div>
    {{-- end of card --}}
    <!-- Delete Confirmation Modal -->
    <div class="modal fade" id="deleteConfirmModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content rounded-4 border-0 shadow">
                <div class="modal-body p-4 text-center">
                    <i class="fa-solid fa-triangle-exclamation text-danger fs-1 mb-3"></i>
                    <h4 class="fw-bold text-dark">Are you sure?</h4>
                    <p class="text-muted mb-4">
                        You want to delete <strong id="deleteSaleName" class="text-dark"></strong>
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
    {{-- ONE invoice popup. Its body is filled by JavaScript when you click a reference --}}
    <div class="modal fade" id="saleDetailModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg modal-dialog-scrollable">
            <div class="modal-content rounded-4 border-0 shadow">
                <div class="modal-header border-bottom-0 d-print-none">
                    {{-- <h5 class="modal-title fw-bold" id="modalSalesName">Invoice</h5> --}}
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>

                <div class="modal-body pt-0" id="saleModalBody">
                    {{-- the invoice is placed here --}}
                </div>

                <div class="modal-footer border-top-0 d-print-none">
                    <a href="#" id="saleModalFull" class="btn btn-outline-secondary">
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
        $(document).ready(function() {
            $('#payment_status').select2({
                theme: 'default',
                width: '100%',
                closeOnSelect: false,
                placeholder: 'Select payment status',
                dropdownCssClass: 'payment-dropdown',
            });
        });

        document.addEventListener('DOMContentLoaded', function() {
            const selectAll = document.getElementById('selectAll');
            const checkboxes = document.querySelectorAll('.sale-checkbox');
            const exportBtn = document.getElementById('exportExcelBtn');
            const searchInput = document.getElementById('liveSearchInput');
            const searchForm = document.getElementById('autoSearchForm');
            const listWrap = document.getElementById('listWrap');

            function checkSelectAll() {
                const checkedCount = document.querySelectorAll('.sale-checkbox:checked').length;
            }
            if (selectAll) {
                selectAll.addEventListener('change', function() {
                    checkboxes.forEach((cb) => (cb.checked = this.checked));
                    checkSelectAll();
                });
            }
            checkboxes.forEach((cb) => cb.addEventListener('change', checkSelectAll));

            if (exportBtn) {
                exportBtn.addEventListener('click', function() {
                    const selected = Array.from(checkboxes)
                        .filter((cb) => cb.checked)
                        .map((cb) => cb.value);

                    if (selected.length === 0) {
                        const container = document.getElementById('jsAlertContainer');
                        container.innerHTML = `
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        <i class="fa-solid fa-triangle-exclamation me-2"></i>Please select at least one sale to export.
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                `;
                        container.scrollIntoView({
                            behavior: 'smooth',
                            block: 'center'
                        });
                        return;
                    }

                    let url = "{{ route('sales.export') }}";
                    url += '?ids=' + selected.join(',');
                    window.location.href = url;
                });
            }

            let timer = null;

            /* =====================================================
               LIVE SEARCH (no page reload)
               ===================================================== */

            // Load a URL in the background and replace only the table
            function loadList(url) {
                fetch(url)
                    .then((response) => response.text())
                    .then((html) => {
                        const newPage = new DOMParser().parseFromString(html, 'text/html');
                        const newList = newPage.getElementById('listWrap');

                        // Safety: if the answer has no table (for example a server error), load the page normally
                        if (!newList) {
                            window.location.href = url;
                            return;
                        }

                        listWrap.innerHTML = newList.innerHTML;
                        history.replaceState({}, '', url);
                    });
            }

            // Build the URL with the new search text
            function searchNow() {
                const url = new URL(window.location.href);
                url.searchParams.set('search', searchInput.value.trim());
                url.searchParams.delete('page');
                loadList(url);
            }

            // Search when the user stops typing
            searchInput.addEventListener('input', function() {
                clearTimeout(timer);
                timer = setTimeout(searchNow, 300);
            });

            // Enter key: search without reloading
            searchForm.addEventListener('submit', function(e) {
                e.preventDefault();
                searchNow();
            });

            // Pagination links: load the next page without reloading
            listWrap.addEventListener('click', function(e) {
                const link = e.target.closest('.pagination a');
                if (!link) return;
                e.preventDefault();
                loadList(link.href);
            });

            /* =====================================================
               INVOICE POPUP
               It asks the invoice page (sales.show) for its HTML and
               puts only the #invoice-area part inside the popup.
               ===================================================== */
            const saleModalEl = document.getElementById('saleDetailModal');
            document.body.appendChild(saleModalEl); // top level of the page, so printing can hide everything else
            const saleModal = new bootstrap.Modal(saleModalEl);
            const saleModalBody = document.getElementById('saleModalBody');
            // const saleModalTitle = document.getElementById('modalSalesName');
            const saleModalFull = document.getElementById('saleModalFull');
            let lastClick = 0; // ignores an old answer if you click another invoice quickly

            // Listens on the whole page, so it still works after the live search replaces the table
            document.addEventListener('click', function(e) {
                const link = e.target.closest('.view-sale-btn');
                if (!link) return;
                e.preventDefault();

                const thisClick = ++lastClick;

                // saleModalTitle.textContent = 'Invoice ' + link.dataset.ref;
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
                        const area = link.dataset.area || 'invoice-area';
                        const invoice = page.getElementById(area);
                        if (!invoice) throw new Error(area + ' not found');

                        saleModalBody.innerHTML = invoice.outerHTML;
                    })
                    .catch(() => {
                        if (thisClick !== lastClick) return;
                        saleModalBody.innerHTML =
                            '<div class="alert alert-danger mb-0">Could not load the invoice. Try "Open full page".</div>';
                    });
            });
        });

        /* Used by onclick="..." in the HTML, so it must be OUTSIDE DOMContentLoaded */
        function changePerPage(value) {
            const url = new URL(window.location.href);
            url.searchParams.set('per_page', value);
            url.searchParams.set('page', 1);
            window.location.href = url.toString();
        }

        function confirmDelete(id, name) {
            document.getElementById('deleteSaleName').textContent = '"' + name + '"';
            const form = document.getElementById('singleDeleteForm');
            form.action = '/sales/' + id;
            const deleteModal = new bootstrap.Modal(document.getElementById('deleteConfirmModal'));
            deleteModal.show();
        }
    </script>
@endsection
