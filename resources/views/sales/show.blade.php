@extends('layouts.app')

@section('title', 'Invoice - ' . $sale->reference_no)

@section('content')
    <style>
        @media print {

            /* Remove layout parts completely (they no longer take space) */
            .sidebar,
            #sidebar,
            aside,
            nav,
            .navbar,
            header,
            footer,
            .main-header,
            .main-footer,
            .topbar,
            .d-print-none {
                display: none !important;
            }

            /* Remove grey background and spacing from the layout */
            html,
            body {
                background: #fff !important;
                overflow: visible !important;
                margin: 0 !important;
                padding: 0 !important;
            }

            /* Layout wrappers: remove side margin, padding and fixed heights */
            body *:not(#invoice-area):not(#invoice-area *) {
                margin-left: 0 !important;
                padding-top: 0 !important;
                padding-bottom: 0 !important;
            }

            .container {
                max-width: 100% !important;
                margin: 0 !important;
                padding: 0 !important;
            }

            #invoice-area {
                box-shadow: none !important;
                border: none !important;
                margin: 0 !important;
                width: 100% !important;
                page-break-inside: avoid;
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

    <div class="container my-4">
        <div class="d-flex justify-content-between align-items-center d-print-none mb-3">
            <a href="{{ route('sales.index') }}" class="btn btn-outline-secondary">
                <i class="fa-solid fa-arrow-left me-1"></i> Back to Sales
            </a>
            <button onclick="window.print()" class="btn border">
                <i class="fa-solid fa-print me-1"></i> Print Invoice
            </button>
        </div>

        <div id="invoice-area" class="card border-0 bg-white p-4 shadow-sm">
            {{--
                The styles for the invoice live INSIDE #invoice-area on purpose.
                The popup on the sales list only copies #invoice-area, so a <style>
                placed outside of it would never reach the popup (or its print).
            --}}
            <style>
                /* title: line - INVOICE - line */
                #invoice-area .inv-title {
                    display: flex;
                    align-items: center;
                    gap: 28px;
                    margin-bottom: 28px;
                }

                #invoice-area .inv-title .line {
                    flex: 1;
                    border-top: 1.5px solid #000;
                }

                #invoice-area .inv-title h2 {
                    margin: 0;
                    font-weight: 700;
                    letter-spacing: 0.5px;
                    color: #000;
                }

                /* the rounded grey box */
                #invoice-area .inv-info {
                    margin-bottom: 10px;
                }

                /* one row = bold label + value sitting on a dotted line */
                #invoice-area .inv-field {
                    display: flex;
                    align-items: flex-end;
                    margin-bottom: 12px;
                    color: #000;
                }

                #invoice-area .inv-field:last-child {
                    margin-bottom: 0;
                }

                #invoice-area .inv-field .label {
                    font-weight: 600;
                    white-space: nowrap;
                    margin-right: 8px;
                }

                #invoice-area .inv-field .value {
                    flex: 1;
                    min-height: 1.5em;
                    padding: 0 4px;
                }
            </style>

            {{-- Return Information (Collapsible table — stays INSIDE #invoice-area so it works in popups too) --}}
            {{-- Return Information (Matches SaleReturn -> items structure) --}}
            @if ($sale->returns && $sale->returns->isNotEmpty())
                <div class="d-print-none mb-3">
                    {{-- Clickable Note --}}
                    <div class="alert alert-info text-center fw-bold py-2 mb-0" role="button" style="cursor: pointer;"
                        data-bs-toggle="collapse" data-bs-target="#saleReturnsCollapse" aria-expanded="false"
                        aria-controls="saleReturnsCollapse">
                        <i class="fa-solid fa-rotate-left me-1"></i>
                        This invoice has {{ $sale->returns->count() }} return(s) for sale #{{ $sale->reference_no }}
                        — <span class="text-decoration-underline">Click to view return details</span>
                    </div>

                    {{-- Expandable Return Table --}}
                    <div class="collapse mt-2" id="saleReturnsCollapse">
                        @foreach ($sale->returns as $saleReturn)
                            <div class="card card-body p-3 border-info mb-2">
                                <div class="d-flex justify-content-between align-items-center mb-2">
                                    <h6 class="fw-bold mb-0">
                                        Return #{{ $saleReturn->reference_no }}
                                        <small class="text-muted fw-normal">
                                            ({{ $saleReturn->date ? \Carbon\Carbon::parse($saleReturn->date)->format('d/m/Y') : '' }})
                                        </small>
                                    </h6>
                                    <a href="{{ route('sale-returns.show', $saleReturn->id) }}"
                                        class="btn btn-sm btn-outline-info text-dark text-decoration-none">
                                        <i class="fa-solid fa-up-right-from-square me-1"></i> View Return Invoice
                                    </a>
                                </div>

                                <div class="table-responsive">
                                    <table class="table table-bordered align-middle mb-0">
                                        <thead class="table-light">
                                            <tr style="border: 2px solid black;">
                                                <th class="bg-secondary text-center text-black" style="width: 5%;">No</th>
                                                <th class="bg-secondary text-black">Product Details</th>
                                                <th class="bg-secondary text-end text-black" style="width: 15%;">Unit Price
                                                </th>
                                                <th class="bg-secondary text-center text-black" style="width: 15%;">Quantity
                                                </th>
                                                <th class="bg-secondary text-end text-black" style="width: 20%;">Subtotal
                                                </th>
                                            </tr>
                                        </thead>
                                        <tbody style="border: 1px solid black;">
                                            @foreach ($saleReturn->items as $index => $item)
                                                <tr>
                                                    <td class="text-center fw-bold text-muted">{{ $index + 1 }}</td>
                                                    <td>
                                                        <span class="fw-semibold">{{ $item->product->name ?? 'Product' }} -
                                                            {{ $item->product->unit->name ?? '' }}</span>
                                                    </td>
                                                    <td class="text-end">${{ number_format($item->unit_price, 2) }}</td>
                                                    <td class="text-danger fw-bold text-center">
                                                        -{{ rtrim(rtrim(number_format((float) $item->quantity, 2), '0'), '.') ?: '0' }}
                                                    </td>
                                                    <td class="text-danger fw-bold text-end">
                                                        -${{ number_format($item->subtotal, 2) }}
                                                    </td>
                                                </tr>
                                            @endforeach
                                        </tbody>
                                        <tfoot class="fw-bold">
                                            <tr>
                                                <td colspan="4" class="text-uppercase text-end" style="padding: 5px;">
                                                    Total Return:</td>
                                                <td class="text-danger text-end" style="padding: 5px;">
                                                    -${{ number_format($saleReturn->total, 2) }}
                                                </td>
                                            </tr>
                                            @if ($saleReturn->refund_amount > 0)
                                                <tr>
                                                    <td colspan="4" class="text-uppercase text-end"
                                                        style="padding: 5px;">Refunded:</td>
                                                    <td class="text-danger text-end" style="padding: 5px;">
                                                        -${{ number_format($saleReturn->refund_amount, 2) }}
                                                    </td>
                                                </tr>
                                            @endif
                                        </tfoot>
                                    </table>
                                </div>

                                @if ($saleReturn->note)
                                    <div class="mt-2"><span class="fw-semibold">Note :</span> {{ $saleReturn->note }}
                                    </div>
                                @endif
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif
            <!-- Title -->
            <div class="inv-title">
                <div class="line"></div>
                <h2>INVOICE</h2>
                <div class="line"></div>
            </div>

            <!-- Customer / Reference box -->
            <div class="inv-info">
                <div class="d-flex" style="width: 100%">
                    <div style="border: 2px solid black; border-radius: 5px; padding: 10px; width: 58%">
                        <div class="inv-field">
                            <span class="label">Customer Name :</span>
                            <span class="value">{{ $sale->customer->name ?? '' }}</span>
                        </div>
                        <div class="inv-field">
                            <span class="label">Phone :</span>
                            <span class="value">{{ $sale->customer->phone ?? '' }}</span>
                        </div>
                        <div class="inv-field">
                            <span class="label">Address :</span>
                            <span class="value">{{ $sale->customer->address ?? '' }}</span>
                        </div>
                    </div>
                    <div style="width: 2%"></div>
                    <div style="border: 2px solid black; border-radius: 5px; padding: 10px; width: 40%">
                        <div class="inv-field">
                            <span class="label">Reference No :</span>
                            <span class="value">{{ $sale->reference_no }}</span>
                        </div>
                        <div class="inv-field">
                            <span class="label">Date :</span>
                            <span
                                class="value">{{ $sale->date ? \Carbon\Carbon::parse($sale->date)->format('d/m/Y') : '' }}</span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Items Table -->
            <div class="table-responsive mb-4">
                <table class="table-bordered table align-middle">
                    <thead class="table-light">
                        <tr style="border: 2px solid black">
                            <th style="width: 5%" class="bg-info text-center text-black">No</th>
                            <th class="bg-info text-black">Product Details</th>
                            <th class="bg-info text-center text-black" style="width: 15%">Unit Price</th>
                            <th class="bg-info text-center text-black" style="width: 15%">Quantity</th>
                            <th class="bg-info text-end text-black" style="width: 20%">Subtotal</th>
                        </tr>
                    </thead>
                    <tbody style="border: 1px solid black">
                        @foreach ($sale->items as $index => $item)
                            <tr>
                                <td class="fw-bold text-muted text-center">{{ $index + 1 }}</td>
                                <td width="50%">
                                    <span class="fw-semibold">{{ $item->product->name ?? 'Product' }} -
                                        {{ $item->product->unit->name ?? '' }}</span>
                                </td>
                                <td class="text-end">${{ number_format($item->unit_price, 2) }}</td>
                                <td class="text-center">
                                    {{ rtrim(rtrim(number_format($item->quantity, 2), '0'), '.') }}
                                </td>
                                <td class="fw-bold text-end">${{ number_format($item->subtotal, 2) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot class="fw-bold">
                        <tr>
                            <td colspan="2"
                                style="border-bottom: 1px solid #fff; border-left: 1px solid #fff; border-right: 1px solid #000;">
                            </td>
                            <td colspan="2" class="text-uppercase text-end"
                                style="padding: 2px; font-size: 14px; border: 1px solid black">
                                Grand Total:
                            </td>
                            <td class="text-primary text-end" style="padding: 2px; border: 1px solid black">
                                ${{ number_format($sale->grand_total, 2) }}
                            </td>
                        </tr>
                        <tr>
                            <td colspan="2"
                                style="border-bottom: 1px solid #fff; border-left: 1px solid #fff; border-right: 1px solid #000;">
                            </td>
                            <td colspan="2" class="text-uppercase text-end"
                                style="padding: 2px; font-size: 14px; border: 1px solid black">
                                Paid Amount:
                            </td>
                            <td class="text-success text-end" style="padding: 2px; border: 1px solid black">
                                ${{ number_format($sale->paid_amount ?? 0, 2) }}
                            </td>
                        </tr>
                        <tr>
                            <td colspan="2"
                                style="border-bottom: 1px solid #fff; border-left: 1px solid #fff; border-right: 1px solid #000;">
                            </td>
                            <td colspan="2" class="text-uppercase text-end"
                                style="padding: 2px; font-size: 14px; border: 1px solid black">
                                Paid:
                            </td>
                            <td class="text-success text-end" style="padding: 2px; border: 1px solid black">
                                ${{ number_format($sale->paid ?? 0, 2) }}
                            </td>
                        </tr>
                        <tr>
                            <td colspan="2"
                                style="border-bottom: 1px solid #fff; border-left: 1px solid #fff; border-right: 1px solid #000;">
                            </td>
                            <td colspan="2" class="text-uppercase text-end"
                                style="padding: 2px; font-size: 14px; border: 1px solid black">
                                Balance:
                            </td>
                            <td class="text-danger text-end" style="padding: 2px; border: 1px solid black">
                                ${{ number_format($sale->balance, 2) }}
                            </td>
                        </tr>
                    </tfoot>
                </table>
                <div>
                    <div class="row g-4 d-flex mt-5">
                        <div class="d-block col-3 text-center">
                            <hr />
                            <p>អ្នកចេញវិក្កយប័ត្រ</p>
                        </div>
                        <div class="d-block col-3 text-center">
                            <hr />
                            <p>អ្នករៀបចំទំនិញ</p>
                        </div>
                        <div class="d-block col-3 text-center">
                            <hr />
                            <p>អ្នកដឹក</p>
                        </div>
                        <div class="d-block col-3 text-center">
                            <hr />
                            <p>អ្នកទទួល</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
