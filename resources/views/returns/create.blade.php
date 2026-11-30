@extends('layouts.app')

@section('title', 'New Sale Return - Store Manager')

@section('content')
    @php
        $fmt = fn ($n) => rtrim(rtrim(number_format((float) $n, 2), '0'), '.') ?: '0';
    @endphp

    <div class="d-flex justify-content-between align-items-center mb-3">
        <div>
            <h3 class="fw-bold text-dark mb-0">New Sale Return</h3>
            <span class="text-muted small">Choose the invoice, then type how many of each product came back.</span>
        </div>
        <a href="{{ route('sale-returns.index') }}" class="btn btn-outline-secondary">
            <i class="fa-solid fa-arrow-left me-1"></i> Back to Returns
        </a>
    </div>
    {{-- 
@if($errors->any())
    <div class="alert alert-danger">
        <i class="fa-solid fa-triangle-exclamation me-2"></i>
        @foreach($errors->all() as $error)
            <div>{{ $error }}</div>
        @endforeach
    </div>
@endif
@if(session('error'))
    <div class="alert alert-danger">{{ session('error') }}</div>
@endif --}}
    {{-- step 2: what comes back --}}
    @if ($sale)
        <form action="{{ route('sale-returns.store') }}" method="POST">
            @csrf
            <input type="hidden" name="sale_id" value="{{ $sale->id }}" />

            <div class="card mb-3 border-0 shadow-sm">
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-md-2">
                            <label class="form-label fw-semibold">Invoice NO</label>
                            <input type="text" class="form-control" value="{{ $sale->reference_no }}" disabled />
                        </div>
                        <div class="col-md-2">
                            <label class="form-label fw-semibold">Return NO</label>
                             <input type="text" class="form-control" value="{{ $nextReferenceNo }}" readonly />
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-semibold">Customer</label>
                            <input
                                type="text"
                                class="form-control"
                                value="{{ $sale->customer->name ?? 'N/A' }}"
                                disabled
                            />
                        </div>
                        <div class="col-md-4">
                            <label for="return-date" class="form-label fw-semibold">Return date</label>
                            <input
                                type="datetime-local"
                                id="return-date"
                                name="date"
                                class="form-control"
                                value="{{ old('date', now()->format('Y-m-d\TH:i')) }}"
                                required
                            />
                        </div>
                    </div>
                </div>
            </div>

            <div class="card mb-5 border-0 shadow-sm">
                <div class="table-responsive">
                    <table class="mb-0 table align-middle">
                        <thead class="table-light">
                            <tr>
                                <th class="ps-3">NO</th>
                                <th>Product</th>
                                <th class="text-end">Unit Price</th>
                                <th class="text-center">Sold</th>
                                <th class="text-center">Already returned</th>
                                <th class="text-center">Can return</th>
                                <th style="width: 150px" class="text-end">Return qty</th>
                                <th class="text-end">Subtotal</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($rows as $i => $row)
                                @php $item = $row['item']; @endphp
                                <tr>
                                    <td class="text-muted fw-bold ps-3">{{ $i + 1 }}</td>
                                    <td class="fw-semibold">{{ $item->product->name ?? 'Product' }}</td>
                                    <td class="text-end">${{ number_format($item->unit_price, 2) }}</td>
                                    <td class="text-center">
                                        {{ $fmt($item->quantity) }} {{ $item->product->unit->name ?? '' }}
                                    </td>
                                    <td class="text-center">{{ $fmt($row['returned']) }}</td>
                                    <td class="fw-bold text-center">{{ $fmt($row['left']) }}</td>
                                    <td>
                                        <input
                                            type="hidden"
                                            name="items[{{ $i }}][sale_item_id]"
                                            value="{{ $item->id }}"
                                        />
                                        <input
                                            type="number"
                                            step="any"
                                            min="0"
                                            max="{{ $row['left'] }}"
                                            name="items[{{ $i }}][quantity]"
                                            value="{{ old('items.' . $i . '.quantity') }}"
                                            class="form-control form-control-sm return-qty text-end"
                                            data-price="{{ $item->unit_price }}"
                                            {{ $row['left'] <= 0 ? 'disabled' : '' }}
                                        />
                                    </td>
                                    <td class="fw-bold line-total text-end">$0.00</td>
                                </tr>
                            @endforeach
                        </tbody>
                        <tfoot class="table-light fw-bold">
                            <tr>
                                <td colspan="7" class="text-uppercase ps-3 text-end">Total return:</td>
                                <td class="text-danger text-end" id="grandTotal">$0.00</td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>
            <div class="card row g-3 mb-3">
                <div class="card-body">
                    <div class="col-md-4">
                        <label class="form-label fw-semibold">Note</label>
                        <textarea
                            style="height: 100px"
                            type="text"
                            name="note"
                            class="form-control"
                            value="{{ old('note') }}"
                            placeholder="Why was it returned? (optional)"
                        ></textarea>
                    </div>
                </div>
            </div>
            <div class="d-flex gap-2">
                <button type="submit" class="btn btn-primary">
                    <i class="fa-solid fa-floppy-disk me-1"></i> Save Return
                </button>
                <a href="{{ route('sale-returns.index') }}" class="btn btn-outline-secondary">Cancel</a>
            </div>
        </form>
    @endif

    <script>
        // choosing an invoice reloads the page with that invoice's products
        document.getElementById('saleSelect').addEventListener('change', function () {
            const url = new URL(window.location.href);
            if (this.value) {
                url.searchParams.set('sale_id', this.value);
            } else {
                url.searchParams.delete('sale_id');
            }
            window.location.href = url.toString();
        });

        // live subtotals and total
        function recalc() {
            let total = 0;
            document.querySelectorAll('.return-qty').forEach(function (input) {
                const line = (parseFloat(input.value) || 0) * parseFloat(input.dataset.price);
                input.closest('tr').querySelector('.line-total').textContent = '$' + line.toFixed(2);
                total += line;
            });
            const grand = document.getElementById('grandTotal');
            if (grand) grand.textContent = '$' + total.toFixed(2);
        }
        document.querySelectorAll('.return-qty').forEach(function (input) {
            input.addEventListener('input', recalc);
        });
        recalc();
    </script>
@endsection
