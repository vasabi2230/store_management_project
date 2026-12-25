@extends('layouts.app')

@section('title', 'Return Invoice - ' . $saleReturn->reference_no)

@section('content')
    @php
        $fmt = fn($n) => rtrim(rtrim(number_format((float) $n, 2), '0'), '.') ?: '0';
    @endphp
    <style>
        @media print {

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

            html,
            body {
                background: #fff !important;
                overflow: visible !important;
                margin: 0 !important;
                padding: 0 !important;
            }

            body *:not(#return-area):not(#return-area *) {
                margin-left: 0 !important;
                padding-top: 0 !important;
                padding-bottom: 0 !important;
            }

            .container {
                max-width: 100% !important;
                margin: 0 !important;
                padding: 0 !important;
            }

            #return-area {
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
            <a href="{{ route('sale-returns.index') }}" class="btn btn-outline-secondary">
                <i class="fa-solid fa-arrow-left me-1"></i> Back to Returns
            </a>
            <button onclick="window.print()" class="btn border">
                <i class="fa-solid fa-print me-1"></i> Print Invoice
            </button>
        </div>

        <div id="return-area" class="card border-0 bg-white p-4 shadow-sm">
            <style>
                #return-area .inv-title {
                    display: flex;
                    align-items: center;
                    gap: 28px;
                    margin-bottom: 28px;
                }

                #return-area .inv-title .line {
                    flex: 1;
                    border-top: 1.5px solid #000;
                }

                #return-area .inv-title h2 {
                    margin: 0;
                    font-weight: 700;
                    letter-spacing: 0.5px;
                    color: #000;
                }

                #return-area .inv-info {
                    margin-bottom: 10px;
                }

                #return-area .inv-field {
                    display: flex;
                    align-items: flex-end;
                    margin-bottom: 12px;
                    color: #000;
                }

                #return-area .inv-field:last-child {
                    margin-bottom: 0;
                }

                #return-area .inv-field .label {
                    font-weight: 600;
                    white-space: nowrap;
                    margin-right: 8px;
                }

                #return-area .inv-field .value {
                    flex: 1;
                    min-height: 1.5em;
                    padding: 0 4px;
                }
            </style>
            @if ($saleReturn->sale)
                <div class="d-print-none">
                    <a href="{{ route('sales.show', $saleReturn->sale_id) }}" class="view-sale-btn text-decoration-none"
                        data-url="{{ route('sales.show', $saleReturn->sale_id) }}">
                        <i class="fa-solid fa-up-right-from-square me-1"></i>
                        Go to original invoice {{ $saleReturn->sale->reference_no }}
                    </a>
                </div>
            @endif
            <!-- Title -->
            <div class="inv-title">
                <div class="line"></div>
                <h2>SALE RETURN</h2>
                <div class="line"></div>
            </div>

            <!-- Customer / Reference box -->
            <div class="inv-info">
                <div class="d-flex" style="width: 100%">
                    <div style="border: 2px solid black; border-radius: 5px; padding: 10px; width: 58%">
                        <div class="inv-field">
                            <span class="label">Customer Name :</span>
                            <span class="value">{{ $saleReturn->customer->name ?? '' }}</span>
                        </div>
                        <div class="inv-field">
                            <span class="label">Phone :</span>
                            <span class="value">{{ $saleReturn->customer->phone ?? '' }}</span>
                        </div>
                        <div class="inv-field">
                            <span class="label">Address :</span>
                            <span class="value">{{ $saleReturn->customer->address ?? '' }}</span>
                        </div>
                    </div>
                    <div style="width: 2%"></div>
                    <div style="border: 2px solid black; border-radius: 5px; padding: 10px; width: 40%">
                        <div class="inv-field">
                            <span class="label">Return No :</span>
                            <span class="value">{{ $saleReturn->reference_no }}</span>
                        </div>
                        <div class="inv-field">
                            <span class="label">Date :</span>
                            <span class="value">{{ $saleReturn->date ? $saleReturn->date->format('d/m/Y') : '' }}</span>
                        </div>
                        <div class="inv-field">
                            <span class="label">Invoice No :</span>
                            <span class="value">{{ $saleReturn->sale->reference_no ?? '' }}</span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Items table: the quantities and the money are MINUS because the goods came back -->
            <div class="table-responsive mb-4">
                <table class="table-bordered table align-middle">
                    <thead class="table-light">
                        <tr style="border: 2px solid black">
                            <th style="width: 5%" class="bg-info text-center text-black">No</th>
                            <th class="bg-info text-black">Product Details</th>
                            <th class="bg-info text-end text-black" style="width: 15%">Unit Price</th>
                            <th class="bg-info text-center text-black" style="width: 15%">Quantity</th>
                            <th class="bg-info text-end text-black" style="width: 20%">Subtotal</th>
                        </tr>
                    </thead>
                    <tbody style="border: 1px solid black">
                        @foreach ($saleReturn->items as $index => $item)
                            <tr>
                                <td class="fw-bold text-muted text-center">{{ $index + 1 }}</td>
                                <td><span class="fw-semibold">{{ $item->product->name ?? 'Product' }} -
                                        {{ $item->product->unit->name ?? '' }}</span>
                                </td>
                                <td class="text-end">${{ number_format($item->unit_price, 2) }}</td>
                                <td class="text-danger fw-bold text-center">
                                    -{{ $fmt($item->quantity) }}
                                </td>
                                <td class="text-danger fw-bold text-end">-${{ number_format($item->subtotal, 2) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot class="fw-bold">
                        @if ($saleReturn->subtotal > 0)
                            <tr>
                                <td colspan="4" class="text-uppercase text-end" style="padding: 5px">Subtotal:</td>
                                <td class="text-end" style="padding: 5px">
                                    -${{ number_format($saleReturn->subtotal, 2) }}
                                </td>
                            </tr>
                            @if ($saleReturn->discount > 0)
                                <tr>
                                    <td colspan="4" class="text-uppercase text-end" style="padding: 5px">
                                        Invoice discount (shared):
                                    </td>
                                    <td class="text-success text-end" style="padding: 5px">
                                        +${{ number_format($saleReturn->discount, 2) }}
                                    </td>
                                </tr>
                            @endif
                        @endif
                        <tr>
                            <td colspan="4" class="text-uppercase text-end" style="padding: 5px">Total Return:</td>
                            <td class="text-danger text-end" style="padding: 5px">
                                -${{ number_format($saleReturn->total, 2) }}
                            </td>
                        </tr>
                        @if ($saleReturn->refund_amount > 0)
                            <tr>
                                <td colspan="4" class="text-uppercase text-end" style="padding: 5px">
                                    Refunded to customer:
                                </td>
                                <td class="text-danger text-end" style="padding: 5px">
                                    -${{ number_format($saleReturn->refund_amount, 2) }}
                                </td>
                            </tr>
                        @endif
                    </tfoot>
                </table>
            </div>

            @if ($saleReturn->note)
                <div class="mb-2"><span class="fw-semibold">Note :</span> {{ $saleReturn->note }}</div>
            @endif
            <div>
                <div class="row g-4 d-flex mt-5">
                    <div class="d-block col-3 text-center" style="">
                        <hr />
                        <p>អ្នកចេញវិក្កយប័ត្រ</p>
                    </div>
                    <div class="d-block col-3 text-center" style="">
                        <hr />
                        <p>អ្នករៀបចំទំនិញ</p>
                    </div>
                    <div class="d-block col-3 text-center" style="">
                        <hr />
                        <p>អ្នកដឹក</p>
                    </div>
                    <div class="d-block col-3 text-center" style="">
                        <hr />
                        <p>អ្នកទទួល</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
