@extends('layouts.app')

@section('title', 'Sales Report - Store Manager')

@section('content')
    @php
        $selectedPayments = (array) request('payment_status', []);
        $byProduct = request()->filled('product_id');
    @endphp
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
            .payment-field
                .select2-container--default
                .select2-selection--multiple
                .select2-selection__choice__remove:hover {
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
            .select2-container--default
                .payment-dropdown
                .select2-results__option--highlighted.select2-results__option--selectable {
                background-color: #5588c4;
                color: #fff;
            }
            /* nudge the placeholder / cursor DOWN. Change the number until it looks centred */
            .payment-field .select2-container--default .select2-search--inline .select2-search__field {
                position: relative;
                top: 4px;
            }
            #saleModalBody #invoice-area {
                box-shadow: none !important;
            }

            /* ===== printing from the popup: print ONLY the invoice ===== */
            @media print {
                body > *:not(#saleDetailModal) {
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
    @php $selectedStatus = array_filter((array) request('payment_status', [])); @endphp
    {{-- filters --}}
    <div class="card mb-3 border-0 shadow-sm" style="border-radius: 0.5rem">
        <div class="card-header d-flex justify-content-between align-items-center">
            <div>
                <h3 class="fw-bold text-dark mb-0">Sales Reports</h3>
                <span class="text-muted small">You can download the table as excel & You can import data using excel file.</span>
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
                            <a href="{{ route('reports.sales.export', request()->query()) }}" class="dropdown-item">
                                <i class="fa-solid fa-file-excel me-2"></i>Export To Excel File
                            </a>
                        </li>
                        {{-- <li><a href="{{ route('sales.create') }}" class="dropdown-item"><i class="fa-solid fa-plus me-1"></i> Add Sale</a></li>
                <li>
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
        <div
            class="collapse {{ request()->hasAny(['customer_id','reference_no','payment_status','product_id','start_date','end_date']) ? 'show' : '' }}"
            id="filterPanel"
        >
            <div class="card-body">
                <form action="{{ route('reports.sales') }}" method="get">
                    <div class="row g-3 mb-3">
                        <div class="col-md-4">
                            <label for="customer_id" class="form-label fw-semibold">Customer</label>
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
                            <label for="reference_no" class="form-label fw-semibold">Reference No</label>
                            <input
                                type="text"
                                name="reference_no"
                                class="form-control"
                                value="{{ request('reference_no') }}"
                            />
                        </div>

                        <div class="col-md-4 payment-field">
                            <label for="payment_status" class="form-label fw-semibold">Payment Status</label>
                            <select id="payment_status" name="payment_status[]" multiple="multiple">
                                @foreach (['pending' => 'Pending', 'partial' => 'Partial', 'paid' => 'Paid'] as $value => $label)
                                    <option
                                        value="{{ $value }}"
                                        {{ in_array($value, $selectedPayments) ? 'selected' : '' }}
                                    >
                                        {{ $label }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    {{-- end of the filter row (this closing tag was missing before) --}}
                    <div class="row g-3">
                        <div class="col-md-4">
                            <label class="form-label fw-semibold">Product</label>
                            <select name="product_id" class="form-select js-example-basic-single">
                                <option value="">Select Product</option>
                                @foreach ($products as $p)
                                    <option
                                        value="{{ $p->id }}"
                                        {{ request('product_id') == $p->id ? 'selected' : '' }}
                                    >
                                        {{ $p->code }} - {{ $p->name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-semibold">Start Date</label>
                            <input
                                type="datetime-local"
                                name="start_date"
                                id="startDate"
                                class="form-control"
                                value="{{ request('start_date') }}"
                            />
                        </div>

                        <div class="col-md-4">
                            <label class="form-label fw-semibold">End Date</label>
                            <input
                                type="datetime-local"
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
                            href="{{ route('reports.sales', ['per_page' => request('per_page', 10)]) }}"
                            class="btn btn-outline-secondary"
                        >
                            <i class="fa-solid fa-rotate-left me-1"></i> Reset
                        </a>
                    </div>
                </form>
            </div>
        </div>
    </div>

    {{-- summary --}}
    <div class="row g-3 mb-3">
        <div class="col-md-3">
            <div class="card border-0 p-3 shadow-sm">
                <small class="text-muted fw-bold">Sales</small>
                <h4 class="fw-bold text-dark mb-0">{{ number_format($totals['count']) }}</h4>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card border-0 p-3 shadow-sm">
                <small class="text-muted fw-bold">Grand Total</small>
                <h4 class="fw-bold text-primary mb-0">${{ number_format($totals['grand_total'], 2) }}</h4>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card border-0 p-3 shadow-sm">
                <small class="text-muted fw-bold">Paid</small>
                <h4 class="fw-bold text-success mb-0">${{ number_format($totals['paid'], 2) }}</h4>
            </div>
        </div>
        <div class="col-md-3">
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
                        <th>Date</th>
                        <th>Reference</th>
                        <th>Customer</th>
                        <th class="text-center">{{ $byProduct ? 'Product Qty' : 'Total Qty' }}</th>
                        <th class="text-end">Total</th>
                        <th class="text-end">Shipping</th>
                        <th class="text-end">Discount</th>
                        <th class="text-end">Grand Total</th>
                        <th class="text-end">Paid</th>
                        <th class="text-end">Balance</th>
                        <th class="text-center">Status</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($sales as $sale)
                        @php
                            $grand = (float) $sale->grand_total;
                            $paid = (float) ($sale->getRawOriginal('paid') ?? 0);
                            $balance = $grand - $paid;
                            $st = strtolower($sale->payment_status ?? 'pending');

                            $pct = (float) ($sale->discount_percent ?? 0);
                            $dol = (float) ($sale->discount_dollar ?? 0);
                            $disc = $pct > 0 ? (float) $sale->total * $pct / 100 : $dol;
                        @endphp
                        <tr>
                            <td class="text-muted fw-bold ps-3">{{ $sales->firstItem() + $loop->index }}</td>
                            <td>{{ $sale->date ? \Carbon\Carbon::parse($sale->date)->format('d/m/Y H:i') : '' }}</td>
                            <td>
                                <a
                                    href="{{ route('sales.show', $sale->id) }}"
                                    class="view-sale-btn fw-bold text-primary text-decoration-none"
                                    data-url="{{ route('sales.show', $sale->id) }}"
                                >
                                    <i class="fa-solid fa-receipt"></i> {{ $sale->reference_no }}
                                </a>
                            </td>
                            <td>
                                <a
                                    href="{{ route('sales.show', $sale->id) }}"
                                    class="view-sale-btn fw-bold text-decoration-none text-black"
                                    data-url="{{ route('sales.show', $sale->id) }}"
                                >{{ $sale->customer->name ?? 'N/A' }}</a>
                            </td>
                            <td class="fw-bold text-center">
                                {{ rtrim(rtrim(number_format((float) $sale->qty, 2), '0'), '.') ?: '0' }}
                            </td>
                            <td class="text-end">${{ number_format((float) $sale->total, 2) }}</td>
                            <td class="text-end">${{ number_format((float) $sale->shipping, 2) }}</td>
                            <td class="text-end">
                                ${{ number_format($disc, 2) }}
                                @if ($pct > 0)
                                    <small class="text-muted">({{ $pct }}%)</small>
                                @endif
                            </td>
                            <td class="fw-bold text-end">${{ number_format($grand, 2) }}</td>
                            <td class="text-success fw-bold text-end">${{ number_format($paid, 2) }}</td>
                            <td class="text-danger fw-bold text-end">${{ number_format($balance, 2) }}</td>
                            <td class="text-center">
                                <span class="badge {{ $st === 'paid' ? 'bg-success' : ($st === 'partial' ? 'bg-warning text-dark' : 'bg-danger') }}">{{ ucfirst($st) }}</span>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="10" class="text-muted py-4 text-center">No sales found for this filter.</td>
                        </tr>
                    @endforelse
                </tbody>
                @if ($sales->count())
                    <tfoot class="table-light fw-bold">
                        <tr>
                            <td colspan="4" class="text-uppercase ps-3 text-end">Total (all filtered):</td>
                            <td class="text-center">
                                {{ rtrim(rtrim(number_format($totals['qty'], 2), '0'), '.') ?: '0' }}
                            </td>
                            <td class="text-end">${{ number_format($totals['total'], 2) }}</td>
                            <td class="text-end">${{ number_format($totals['shipping'], 2) }}</td>
                            <td class="text-end">${{ number_format($totals['discount'], 2) }}</td>
                            <td class="text-end">${{ number_format($totals['grand_total'], 2) }}</td>
                            <td class="text-success text-end">${{ number_format($totals['paid'], 2) }}</td>
                            <td class="text-danger text-end">${{ number_format($totals['balance'], 2) }}</td>
                            <td></td>
                        </tr>
                    </tfoot>
                @endif
            </table>
        </div>

        @if ($sales->hasPages())
            <div class="card-footer border-top-0 d-print-none bg-white py-3">
                <div class="d-flex justify-content-between align-items-center">
                    <div class="small text-muted">
                        Showing {{ $sales->firstItem() }} to {{ $sales->lastItem() }} of {{ $sales->total() }} results
                    </div>
                    <div>{{ $sales->appends(request()->query())->links('pagination::bootstrap-4') }}</div>
                </div>
            </div>
        @endif
    </div>

    <div class="modal fade" id="saleDetailModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg modal-dialog-scrollable">
            <div class="modal-content rounded-4 border-0 shadow">
                <div class="modal-header border-bottom-0 d-print-none">
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body pt-0" id="saleModalBody"></div>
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
        $(document).ready(function () {
            $('#payment_status').select2({
                theme: 'default',
                width: '100%',
                closeOnSelect: false,
                placeholder: 'Select payment status',
                dropdownCssClass: 'payment-dropdown',
            });
        });
        document.addEventListener('DOMContentLoaded', function () {
            const saleModalEl = document.getElementById('saleDetailModal');
            document.body.appendChild(saleModalEl); // top level of the page, so printing can hide everything else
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
    </script>
@endsection
