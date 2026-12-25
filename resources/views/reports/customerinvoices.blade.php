@extends('layouts.app')

@section('title', $customer->name . ' - Customer Report')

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

            #saleModalBody #invoice-area {
                box-shadow: none !important;
            }

            @media print {

                /* printing the invoice popup: print ONLY the invoice */
                body>*:not(#saleDetailModal) {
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

                #saleDetailModal .modal-body {
                    overflow: visible !important;
                    padding: 0 !important;
                }

                #saleModalBody #invoice-area {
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
    @endpush

    @php
        $fmt = fn($n) => rtrim(rtrim(number_format((float) $n, 2), '0'), '.') ?: '0';
        $selectedStatus = array_filter((array) request('payment_status', []));
    @endphp

    <div class="d-flex justify-content-between align-items-center mb-3">
        <div>
            <h3 class="fw-bold text-dark mb-0"><i class="fa-solid fa-user me-1"></i> {{ $customer->name }}</h3>
            <span class="text-muted small">
                Invoices
                @if (request('start_date') || request('end_date'))
                    &middot; {{ request('start_date') ?: 'start' }} to {{ request('end_date') ?: 'today' }}
                @endif
            </span>
        </div>
        <a href="{{ route('reports.customers', request()->only('start_date', 'end_date')) }}"
            class="btn btn-outline-secondary">
            <i class="fa-solid fa-arrow-left me-1"></i> Back to Customer Report
        </a>
    </div>

    {{-- filters --}}
    <div class="card mb-3 border-0 shadow-sm">
        <div class="card-body">
            <form action="{{ route('reports.customers.show', $customer->id) }}" method="GET"
                class="row g-3 align-items-end">
                <div class="col-md-3 payment-field">
                    <label for="reference_no" class="form-label fw-semibold">Reference No</label>
                    <select id="reference_no" name="reference_no[]" class="form-select js-example-basic-single">
                        <option value="">Select Reference No</option>
                        @foreach ($allSales as $sale)
                            <option value="{{ $sale->reference_no }}"
                                {{ in_array($sale->reference_no, (array) request('reference_no', [])) ? 'selected' : '' }}>
                                {{ $sale->reference_no }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3 payment-field">
                    <label for="payment_status" class="form-label fw-semibold">Payment Status</label>
                    <select id="payment_status" name="payment_status[]" multiple="multiple">
                        @foreach (['pending' => 'Pending', 'partial' => 'Partial', 'paid' => 'Paid'] as $value => $label)
                            <option value="{{ $value }}" {{ in_array($value, $selectedStatus) ? 'selected' : '' }}>
                                {{ $label }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label fw-semibold">From</label>
                    <input type="date" name="start_date" class="form-control" value="{{ request('start_date') }}" />
                </div>
                <div class="col-md-3">
                    <label class="form-label fw-semibold">To</label>
                    <input type="date" name="end_date" class="form-control" value="{{ request('end_date') }}" />
                </div>
                <div class="col-md-3 d-flex gap-2">
                    <button type="submit" class="btn btn-primary">
                        <i class="fa-solid fa-magnifying-glass me-1"></i> Show
                    </button>
                    <a href="{{ route('reports.customers.show', $customer->id) }}"
                        class="btn btn-outline-secondary">Reset</a>
                </div>
            </form>
        </div>
    </div>

    <div id="customer-area">
        {{-- summary --}}
        <div class="row g-3 mb-3">
            <div class="col-md-2">
                <div class="card border-0 p-3 shadow-sm">
                    <small class="text-muted fw-bold">Invoices</small>
                    <h5 class="fw-bold text-dark mb-0">{{ number_format($totals['invoices']) }}</h5>
                </div>
            </div>
            <div class="col-md-2">
                <div class="card border-0 p-3 shadow-sm">
                    <small class="text-muted fw-bold">Total Qty</small>
                    <h5 class="fw-bold text-dark mb-0">{{ $fmt($totals['qty']) }}</h5>
                </div>
            </div>
            <div class="col-md-2">
                <div class="card border-0 p-3 shadow-sm">
                    <small class="text-muted fw-bold">Total</small>
                    <h5 class="fw-bold text-primary mb-0">${{ number_format($totals['grand_total'], 2) }}</h5>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card border-0 p-3 shadow-sm">
                    <small class="text-muted fw-bold">Paid</small>
                    <h5 class="fw-bold text-success mb-0">${{ number_format($totals['paid'], 2) }}</h5>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card border-0 p-3 shadow-sm">
                    <small class="text-muted fw-bold">Balance</small>
                    <h5 class="fw-bold text-danger mb-0">${{ number_format($totals['balance'], 2) }}</h5>
                </div>
            </div>
        </div>

        <div class="card border-0 shadow-sm" style="overflow: hidden; scroll-behavior: smooth">
            <div class="card-body border-bottom" data-modal-hide>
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
                            <th>Invoice</th>
                            <th>Date</th>
                            <th class="text-center">Qty</th>
                            <th class="text-end">Total</th>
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
                                $st = strtolower($sale->payment_status ?? 'pending');
                            @endphp
                            <tr>
                                <td class="text-muted fw-bold ps-3">{{ $sales->firstItem() + $loop->index }}</td>
                                <td>
                                    {{-- opens the invoice popup (href is only a fallback if JavaScript fails) --}}
                                    <a href="{{ route('sales.show', $sale->id) }}"
                                        class="view-sale-btn fw-bold text-primary text-decoration-none"
                                        data-url="{{ route('sales.show', $sale->id) }}">
                                        <i class="fa-solid fa-receipt"></i> {{ $sale->reference_no }}
                                    </a>
                                </td>
                                <td>
                                    {{ $sale->date ? \Carbon\Carbon::parse($sale->date)->format('d/m/Y H:i') : '' }}
                                </td>
                                <td class="text-center">{{ $fmt($sale->items_qty) }}</td>
                                <td class="fw-bold text-end">${{ number_format($grand, 2) }}</td>
                                <td class="text-success fw-bold text-end">${{ number_format($paid, 2) }}</td>
                                <td class="text-danger fw-bold text-end">${{ number_format($grand - $paid, 2) }}</td>
                                <td class="text-center">
                                    <span
                                        class="badge {{ $st === 'paid' ? 'bg-success' : ($st === 'partial' ? 'bg-warning text-dark' : 'bg-danger') }}">{{ ucfirst($st) }}</span>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="text-muted py-4 text-center">
                                    No invoices found for this filter.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                    @if ($sales->count())
                        <tfoot class="table-light fw-bold">
                            <tr>
                                <td colspan="3" class="text-uppercase ps-3 text-end">Total (all filtered):</td>
                                <td class="text-center">{{ $fmt($totals['qty']) }}</td>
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
    </div>
    {{-- /customer-area: the Customer Report popup copies only this block --}}

    {{-- invoice popup (same as the Sales page) --}}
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
            const saleModalEl = document.getElementById('saleDetailModal');
            document.body.appendChild(saleModalEl); // top level of the page, so printing can hide everything else
            const saleModal = new bootstrap.Modal(saleModalEl);
            const saleModalBody = document.getElementById('saleModalBody');
            const saleModalFull = document.getElementById('saleModalFull');
            let lastClick = 0;

            document.addEventListener('click', function(e) {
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
