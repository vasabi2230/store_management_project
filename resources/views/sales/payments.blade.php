@extends('layouts.app')

@section('title', 'Payments - '.$sale->reference_no)

@section('content')
    @php
        $grandTotal = round((float) $sale->grand_total, 2);
        $paid = round((float) $sale->payments->sum('amount'), 2);
        $balance = round($grandTotal - $paid, 2);
        $status = strtolower($sale->payment_status);
        $badge = $status === 'paid' ? 'bg-success' : ($status === 'partial' ? 'bg-warning text-dark' : 'bg-danger');
    @endphp

    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h3 class="fw-bold text-dark mb-0">Payments</h3>
            <span class="text-muted"> {{ $sale->reference_no }} &middot; {{ $sale->customer->name ?? 'N/A' }} </span>
        </div>
        <a href="{{ route('sale-payments.index') }}" class="btn btn-outline-secondary">
            <i class="fa-solid fa-arrow-left me-1"></i> Back to list
        </a>
    </div>

    {{-- messages --}}
    {{-- @if(session('success'))
    <div class="alert alert-success alert-dismissible fade show" role="alert">
        <i class="fa-solid fa-circle-check me-2"></i> {{ session('success') }}
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
@endif
@if($errors->any())
    <div class="alert alert-danger alert-dismissible fade show" role="alert">
        <i class="fa-solid fa-triangle-exclamation me-2"></i>
        <ul class="mb-0 ps-3">
            @foreach($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
@endif --}}

    {{-- summary --}}
    <div class="row g-3 mb-3">
        <div class="col-md-3">
            <div class="card h-100 border-0 p-3 shadow-sm">
                <small class="text-muted fw-bold">Grand Total</small>
                <h4 class="fw-bold text-primary mb-0">${{ number_format($grandTotal, 2) }}</h4>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card h-100 border-0 p-3 shadow-sm">
                <small class="text-muted fw-bold">Paid</small>
                <h4 class="fw-bold text-success mb-0">${{ number_format($paid, 2) }}</h4>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card h-100 border-0 p-3 shadow-sm">
                <small class="text-muted fw-bold">Balance</small>
                <h4 class="fw-bold text-danger mb-0">${{ number_format($balance, 2) }}</h4>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card h-100 border-0 p-3 shadow-sm">
                <small class="text-muted fw-bold">Payment Status</small>
                <div><span class="badge {{ $badge }} fs-6 px-3 py-2 mt-1">{{ $sale->payment_status }}</span></div>
            </div>
        </div>
    </div>

    {{-- add payment --}}
    <div class="card mb-3 border-0 shadow-sm">
        <div class="card-header bg-white">
            <h5 class="fw-bold mb-0"><i class="fa-solid fa-plus me-1"></i> Add Payment</h5>
        </div>
        <div class="card-body">
            @if ($balance > 0)
                <form action="{{ route('sales.payments.store', $sale->id) }}" method="POST">
                    @csrf
                    <div class="row g-3">
                        <div class="col-md-3">
                            <label for="date" class="form-label fw-bold">Date <span class="text-danger">*</span></label>
                            <input
                                type="datetime-local"
                                name="date"
                                id="date"
                                class="form-control"
                                value="{{ old('date', date('Y-m-d\TH:i')) }}"
                                required
                            />
                        </div>
                        <div class="col-md-3">
                            <label for="amount" class="form-label fw-bold"
                                >Amount ($) <span class="text-danger">*</span></label>
                            <input
                                type="number"
                                step="0.01"
                                min="0.01"
                                max="{{ $balance }}"
                                name="amount"
                                id="amount"
                                class="form-control @error('amount') is-invalid @enderror"
                                value="{{ old('amount', $balance) }}"
                                required
                            />
                            <div class="form-text">Balance: ${{ number_format($balance, 2) }}</div>
                        </div>
                        <div class="col-md-3">
                            <label for="method" class="form-label fw-bold"
                                >Method <span class="text-danger">*</span></label>
                            <select name="method" id="method" class="form-select" required>
                                @foreach ($methods as $value => $label)
                                    <option value="{{ $value }}" {{ old('method') == $value ? 'selected' : '' }}>
                                        {{ $label }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label for="note" class="form-label fw-bold">Note</label>
                            <input
                                type="text"
                                name="note"
                                id="note"
                                class="form-control"
                                maxlength="255"
                                value="{{ old('note') }}"
                            />
                        </div>
                    </div>
                    <button type="submit" class="btn btn-primary mt-3">
                        <i class="fa-solid fa-floppy-disk me-1"></i> Save Payment
                    </button>
                </form>
            @else
                <div class="text-success fw-semibold">
                    <i class="fa-solid fa-circle-check me-1"></i> This sale is fully paid. There is no balance to pay.
                </div>
            @endif
        </div>
    </div>

    {{-- payment history --}}
    <div class="card border-0 shadow-sm">
        <div class="card-header bg-white">
            <h5 class="fw-bold mb-0"><i class="fa-solid fa-clock-rotate-left me-1"></i> Payment History</h5>
        </div>
        <div class="table-responsive">
            <table class="table-hover mb-0 table align-middle">
                <thead class="table-light">
                    <tr>
                        <th class="ps-3" style="width: 5%">NO</th>
                        <th>Date</th>
                        <th>Receipt No</th>
                        <th>Method</th>
                        <th>Note</th>
                        <th class="text-end">Amount</th>
                        <th class="text-center" style="width: 10%">Action</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($sale->payments as $payment)
                        <tr>
                            <td class="text-muted fw-bold ps-3">{{ $loop->iteration }}</td>
                            <td>{{ $payment->date ? $payment->date->format('d/m/Y H:i') : '' }}</td>
                            <td>{{ $payment->reference_no ?: '-' }}</td>
                            <td>{{ $methods[$payment->paid_by] ?? ucfirst($payment->paid_by ?: 'N/A') }}</td>
                            <td>{{ $payment->note ?: '-' }}</td>
                            <td class="fw-bold text-success text-end">${{ number_format($payment->amount, 2) }}</td>
                            <td class="text-center">
                                <form
                                    action="{{ route('sales.payments.destroy', [$sale->id, $payment->id]) }}"
                                    method="POST"
                                    onsubmit="return confirm('Delete this payment of ${{ number_format($payment->amount, 2) }}?')"
                                >
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-outline-danger" title="Delete payment">
                                        <i class="fa-solid fa-trash"></i>
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-muted py-4 text-center">No payments yet.</td>
                        </tr>
                    @endforelse
                </tbody>
                @if ($sale->payments->count())
                    <tfoot class="table-light fw-bold">
                        <tr>
                            <td colspan="5" class="text-uppercase text-end">Total Paid:</td>
                            <td class="text-success text-end">${{ number_format($paid, 2) }}</td>
                            <td></td>
                        </tr>
                    </tfoot>
                @endif
            </table>
        </div>
    </div>
@endsection
