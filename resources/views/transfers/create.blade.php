@extends('layouts.app')

@section('title', 'Request stock transfer - Store Manager')

@section('content')
    @php
        $isAdmin = auth()->user()->isAdmin();
        $myBranchName = $myBranchId ? ($branches->firstWhere('id', $myBranchId)->name ?? '-') : null;
    @endphp

    <div class="d-flex justify-content-between align-items-center mb-3">
        <div>
            <h3 class="fw-bold text-dark mb-0">Request stock transfer</h3>
            <span class="text-muted small">
                @if ($isAdmin)
                    Choose the branch that needs the stock and the branch that gives it.
                @else
                    The stock comes into <strong>{{ $myBranchName }}</strong> (your branch).
                @endif
            </span>
        </div>
        <a href="{{ route('transfers.index') }}" class="btn btn-outline-secondary">
            <i class="fa-solid fa-arrow-left me-1"></i> Back to transfers
        </a>
    </div>

    <form method="POST" action="{{ route('transfers.store') }}" class="card border-0 shadow-sm">
        @csrf
        <div class="card-body">
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label fw-bold">Product <span class="text-danger">*</span></label>
                    <select name="product_id" id="product_id" class="form-select js-example-basic-single" required>
                        <option value="">-- Select product --</option>
                        @foreach ($products as $p)
                            <option value="{{ $p->id }}" {{ (string) old('product_id', $prefill['product_id']) === (string) $p->id ? 'selected' : '' }}>
                                [{{ $p->code }}] {{ $p->name }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label fw-bold">Quantity <span class="text-danger">*</span></label>
                    <input type="number" step="0.01" min="0.01" name="quantity" id="quantity" class="form-control"
                           value="{{ old('quantity', $prefill['quantity'] ?: 1) }}" required>
                </div>
                <div class="col-md-3"></div>

                {{-- the branch that RECEIVES --}}
                <div class="col-md-4">
                    <label class="form-label fw-bold">To branch (receives) <span class="text-danger">*</span></label>
                    @if ($isAdmin)
                        <select name="to_branch_id" id="to_branch_id" class="form-select js-example-basic-single" required>
                            <option value="">-- Select branch --</option>
                            @foreach ($branches as $b)
                                <option value="{{ $b->id }}" {{ (string) old('to_branch_id', $prefill['to_branch_id']) === (string) $b->id ? 'selected' : '' }}>{{ $b->name }}</option>
                            @endforeach
                        </select>
                    @else
                        <input type="text" class="form-control" value="{{ $myBranchName }}" disabled>
                        <div class="form-text">A staff member can only ask for stock for his own branch.</div>
                    @endif
                </div>
                <div class="col-md-4">
                    <label class="form-label fw-bold">Into warehouse <span class="text-danger">*</span></label>
                    <select name="to_warehouse_id" id="to_warehouse_id" class="form-select js-example-basic-single" required>
                        <option value="">-- Select warehouse --</option>
                    </select>
                </div>

                {{-- the branch that GIVES --}}
                <div class="col-md-4">
                    <label class="form-label fw-bold">From branch (gives) <span class="text-danger">*</span></label>
                    <select name="from_branch_id" id="from_branch_id" class="form-select js-example-basic-single" required>
                        <option value="">-- Select branch --</option>
                    </select>
                </div>

                <div class="col-12">
                    <div id="stockInfo" class="alert alert-light border mb-0 d-none"></div>
                </div>

                <div class="col-12">
                    <label class="form-label fw-bold">Note</label>
                    <textarea name="note" class="form-control" rows="2" placeholder="Why do you need it? (optional)">{{ old('note') }}</textarea>
                </div>
            </div>
        </div>
        <div class="card-footer bg-white border-top-0 d-flex gap-2">
            <button type="submit" class="btn btn-primary"><i class="fa-solid fa-paper-plane me-1"></i> Send request</button>
            <a href="{{ route('transfers.index') }}" class="btn btn-outline-secondary">Cancel</a>
        </div>
    </form>
@endsection

@push('scripts')
<script>
    (function () {
        const STOCK = @json($stockMap);          // { productId: { branchId: qty } }
        const WAREHOUSES = @json($warehouses);   // [{ id, name, branch_id }]
        const BRANCHES = @json($branches->map(fn ($b) => ['id' => $b->id, 'name' => $b->name])->values());
        const MY_BRANCH = @json($myBranchId);
        const OLD = {
            from: @json((string) old('from_branch_id', $prefill['from_branch_id'])),
            warehouse: @json((string) old('to_warehouse_id')),
        };

        const $product = $('#product_id');
        const $to = $('#to_branch_id');
        const $toWh = $('#to_warehouse_id');
        const $from = $('#from_branch_id');
        const info = document.getElementById('stockInfo');

        const num = (n) => (Math.round(n * 100) / 100).toString();
        const toBranch = () => MY_BRANCH ? String(MY_BRANCH) : String($to.val() || '');
        const stockOf = (pid, bid) => ((STOCK[pid] || {})[bid]) || 0;

        function fillWarehouses() {
            const keep = $toWh.val() || OLD.warehouse;
            const list = WAREHOUSES.filter((w) => String(w.branch_id) === toBranch());
            $toWh.empty().append(new Option('-- Select warehouse --', '', false, false));
            list.forEach((w) => $toWh.append(new Option(w.name, w.id, false, String(w.id) === String(keep))));
            if (list.length === 1 && !$toWh.val()) $toWh.val(list[0].id);
            $toWh.trigger('change.select2');
        }

        function fillFrom() {
            const pid = $product.val();
            const keep = $from.val() || OLD.from;
            $from.empty().append(new Option('-- Select branch --', '', false, false));

            BRANCHES.forEach((b) => {
                if (String(b.id) === toBranch()) return;               // the receiving branch cannot give
                const have = pid ? stockOf(pid, b.id) : null;
                const label = have === null ? b.name : b.name + ' - ' + num(have) + ' in stock';
                const opt = new Option(label, b.id, false, String(b.id) === String(keep));
                if (have !== null && have <= 0) opt.disabled = true;   // nothing to give
                $from.append(opt);
            });
            $from.trigger('change.select2');
        }

        function showInfo() {
            const pid = $product.val();
            if (!pid) { info.classList.add('d-none'); return; }

            const parts = BRANCHES.map((b) => {
                const q = stockOf(pid, b.id);
                const mine = String(b.id) === toBranch();
                return '<span class="badge ' + (q > 0 ? 'bg-success' : 'bg-secondary') + ' me-1">' +
                       b.name + (mine ? ' (receives)' : '') + ': ' + num(q) + '</span>';
            });
            info.innerHTML = '<strong>Stock of this product:</strong> ' + parts.join(' ');
            info.classList.remove('d-none');
        }

        function refresh() { fillFrom(); showInfo(); }

        $product.on('change', refresh);
        $to.on('change', function () { fillWarehouses(); refresh(); });

        fillWarehouses();
        refresh();
    })();
</script>
@endpush
