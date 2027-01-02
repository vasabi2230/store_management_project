@extends('layouts.app')

@section('title', 'Purchase ' . $purchase->reference_no)

@section('content')
    @push('styles')
        <style>
            @media print {

                /* hide everything except the invoice */
                .app-sidebar,
                .topbar,
                .d-print-none,
                .alert {
                    display: none !important;
                }

                /* the layout pushes the content to the right for the sidebar, so remove that */
                .app-main {
                    margin-left: 0 !important;
                }

                .main-content {
                    padding: 0 !important;
                }

                /* white page, flat invoice */
                html,
                body {
                    background: #fff !important;
                }

                #invoice-area {
                    box-shadow: none !important;
                    border: 0 !important;
                    border-radius: 0 !important;
                    padding: 15mm !important;
                    /* page margin, since @page margin is 0 */
                }

                /* keep badge and table colours */
                * {
                    -webkit-print-color-adjust: exact;
                    print-color-adjust: exact;
                }

                /* margin 0 also removes Chrome's header and footer (date, title, URL) */
                @page {
                    size: A4;
                    margin: 0;
                }
            }
        </style>
    @endpush
    @php
        $status = strtolower($purchase->payment_status ?? 'pending');
        $badge = $status === 'paid' ? 'bg-success' : ($status === 'partial' ? 'bg-warning text-dark' : 'bg-danger');
    @endphp

    <div class="d-flex justify-content-between align-items-center d-print-none mb-4">
        <h3 class="fw-bold text-dark mb-0">Purchase Invoice</h3>
        <div class="d-flex gap-2">
            <a href="{{ route('purchases.payments', $purchase->id) }}" class="btn btn-outline-primary">
                <i class="fa-solid fa-money-bill-wave me-1"></i> Payments
            </a>
            <button type="button" class="btn btn-primary" onclick="window.print()">
                <i class="fa-solid fa-print me-1"></i> Print
            </button>
            <a href="{{ route('purchases.index') }}" class="btn btn-outline-secondary">
                <i class="fa-solid fa-arrow-left me-1"></i> Back
            </a>
        </div>
    </div>

    {{-- the popup on the Purchases page copies ONLY this block --}}
    <div id="invoice-area" class="card border-0 p-4 shadow-sm">
        <div class="d-flex justify-content-between mb-4">
            <div>
                <h4 class="fw-bold mb-1">{{ $purchase->reference_no }}</h4>
                <div class="text-muted">{{ \Carbon\Carbon::parse($purchase->date)->format('d/m/Y H:i') }}</div>
            </div>
            <div class="text-end">
                <span
                    class="badge {{ $badge }} fs-6 px-3 py-2">{{ ucfirst($purchase->payment_status ?? 'pending') }}</span>
            </div>
        </div>

        <div class="row g-3 mb-4">
            <div class="col-md-3">
                <small class="text-muted d-block">Supplier</small>
                <strong>{{ $purchase->supplier->name ?? 'N/A' }}</strong>
            </div>
            <div class="col-md-3">
                <small class="text-muted d-block">Branch</small>
                <strong>{{ $purchase->branch->name ?? 'N/A' }}</strong>
            </div>
            <div class="col-md-3">
                <small class="text-muted d-block">Warehouse</small>
                <strong>{{ $purchase->warehouse->name ?? 'N/A' }}</strong>
            </div>
            <div class="col-md-3">
                <small class="text-muted d-block">Created By</small>
                <strong>{{ $purchase->user->name ?? 'System' }}</strong>
            </div>
        </div>

        <div class="table-responsive">
            <table class="table-bordered mb-0 table align-middle">
                <thead class="table-light">
                    <tr>
                        <th style="width: 5%" class="text-center">NO</th>
                        <th>Code</th>
                        <th>Product</th>
                        <th class="text-end">Cost</th>
                        <th class="text-center">Qty</th>
                        <th class="text-end">Subtotal</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($purchase->items as $item)
                        <tr>
                            <td class="text-muted fw-bold text-center">{{ $loop->iteration }}</td>
                            <td>{{ $item->product->code ?? '-' }}</td>
                            <td>{{ $item->product->name ?? 'Deleted product' }}</td>
                            <td class="text-end">${{ number_format($item->cost, 2) }}</td>
                            <td class="text-center">{{ rtrim(rtrim(number_format($item->quantity, 2), '0'), '.') }}</td>
                            <td class="fw-bold text-end">${{ number_format($item->subtotal, 2) }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-muted py-3 text-center">No items.</td>
                        </tr>
                    @endforelse
                </tbody>
                <tfoot class="fw-bold">
                    <tr>
                        <td colspan="5" class="text-end">Total</td>
                        <td class="text-end">${{ number_format($purchase->total, 2) }}</td>
                    </tr>
                    @if (($purchase->shipping ?? 0) > 0)
                        <tr>
                            <td colspan="5" class="text-end">Shipping</td>
                            <td class="text-end">${{ number_format($purchase->shipping, 2) }}</td>
                        </tr>
                    @endif
                    <tr>
                        <td colspan="5" class="text-end">Grand Total</td>
                        <td class="text-primary text-end">${{ number_format($purchase->grand_total, 2) }}</td>
                    </tr>
                    <tr>
                        <td colspan="5" class="text-end">Paid</td>
                        <td class="text-success text-end">${{ number_format($purchase->paid, 2) }}</td>
                    </tr>
                    <tr>
                        <td colspan="5" class="text-end">Balance</td>
                        <td class="text-danger text-end">${{ number_format($purchase->balance, 2) }}</td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>
@endsection
