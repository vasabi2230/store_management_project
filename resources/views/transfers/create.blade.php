@extends('layouts.app')

@section('title', 'Request stock transfer - Store Manager')

@section('content')
    @php
        $isAdmin = auth()->user()->isAdmin();
        $myBranchName = $myBranchId ? $branches->firstWhere('id', $myBranchId)->name ?? '-' : null;

        // the products that are already in the table: after an error (old input) or from the sale form's button
        $oldItems = collect(old('items', []))->map(fn($row) => $row['quantity'] ?? 1)->all();
        if (!$oldItems && $prefill['product_id']) {
            $oldItems = [$prefill['product_id'] => $prefill['quantity'] ?: 1];
        }
    @endphp

    <div class="d-flex justify-content-between align-items-center mb-3">
        <div>
            <h3 class="fw-bold text-dark mb-0">Request stock transfer</h3>
            <span class="text-muted small">
                @if ($isAdmin)
                    Choose where the stock comes from and where it goes. You can send many products in one request.
                @else
                    The stock comes into <strong>{{ $myBranchName }}</strong> (your branch).
                @endif
            </span>
        </div>
        <a href="{{ route('transfers.index') }}" class="btn btn-outline-secondary">
            <i class="fa-solid fa-arrow-left me-1"></i> Back to transfers
        </a>
    </div>

    <form method="POST" action="{{ route('transfers.store') }}" id="transferForm" class="card border-0 shadow-sm">
        @csrf
        <div class="card-body">
            <div class="row g-3">

                {{-- internal transfer: same branch, two warehouses --}}
                <div class="col-12">
                    <div class="bg-light rounded border p-3">
                        <div class="form-check form-switch mb-0">
                            <input class="form-check-input" type="checkbox" role="switch" name="internal" id="internal"
                                value="1" {{ old('internal') ? 'checked' : '' }}>
                            <label class="form-check-label fw-bold" for="internal">
                                Internal transfer: between two warehouses of the SAME branch
                            </label>
                        </div>
                        {{-- <div class="form-text ms-1">
                            Not ticked = the stock comes from another branch.
                        </div> --}}
                    </div>
                </div>

                <div class="col-md-6">
                    <label class="form-label fw-bold">From branch (gives) <span class="text-danger">*</span></label>
                    <select name="from_branch_id" id="from_branch_id" class="form-select js-example-basic-single" required>
                        <option value="">-- Select branch --</option>
                    </select>
                </div>

                <div class="col-md-6">
                    <label class="form-label fw-bold">To branch (receives) <span class="text-danger">*</span></label>
                    @if ($isAdmin)
                        <select name="to_branch_id" id="to_branch_id" class="form-select js-example-basic-single" required>
                            <option value="">-- Select branch --</option>
                            @foreach ($branches as $b)
                                <option value="{{ $b->id }}"
                                    {{ (string) old('to_branch_id', $prefill['to_branch_id']) === (string) $b->id ? 'selected' : '' }}>
                                    {{ $b->name }}</option>
                            @endforeach
                        </select>
                    @else
                        <input type="text" class="form-control" value="{{ $myBranchName }}" disabled>
                        <div class="form-text">A staff member can only ask for stock for his own branch.</div>
                    @endif
                </div>

                <div class="col-md-6 d-none" id="fromWhBox">
                    <label class="form-label fw-bold">From warehouse (gives) <span class="text-danger">*</span></label>
                    <select name="from_warehouse_id" id="from_warehouse_id" class="form-select js-example-basic-single">
                        <option value="">-- Select warehouse --</option>
                    </select>
                </div>

                <div class="col-md-6" id="toWhBox">
                    <label class="form-label fw-bold">To warehouse (receives) <span class="text-danger">*</span></label>
                    <select name="to_warehouse_id" id="to_warehouse_id" class="form-select js-example-basic-single"
                        required>
                        <option value="">-- Select warehouse --</option>
                    </select>
                </div>

                {{-- products --}}
                <div class="col-12">
                    <label class="form-label fw-bold">Add product <span class="text-danger">*</span></label>
                    <select id="add_product" class="form-select js-example-basic-single">
                        <option value="">-- Search by code (IMEI / serial) or name, then click to add --</option>
                        @foreach ($products as $p)
                            <option value="{{ $p->id }}">[{{ $p->code }}] {{ $p->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="col-12">
                    <div class="table-responsive">
                        <table class="table table-bordered align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th class="text-center" style="width: 60px">NO</th>
                                    <th>Product (Code - Name)</th>
                                    <th class="text-end" style="width: 160px">Available now</th>
                                    <th style="width: 180px">Quantity</th>
                                    <th class="text-center" style="width: 70px">Action</th>
                                </tr>
                            </thead>
                            <tbody id="items"></tbody>
                            <tfoot class="table-light fw-bold">
                                <tr>
                                    <td colspan="3" class="text-uppercase text-end">Total quantity:</td>
                                    <td class="text-end text-primary fs-5" id="totalQty">0</td>
                                    <td></td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                    <div id="emptyHint" class="text-muted small mt-1">No product added yet.</div>
                    <div class="form-text" id="availHelp"></div>
                </div>

                <div class="col-12">
                    <label class="form-label fw-bold">Note</label>
                    <textarea name="note" class="form-control" rows="2" placeholder="Why do you need it? (optional)">{{ old('note') }}</textarea>
                </div>
            </div>
        </div>
        <div class="card-footer bg-white border-top-0 d-flex gap-2">
            <button type="submit" class="btn btn-primary"><i class="fa-solid fa-paper-plane me-1"></i> Send
                request</button>
            <a href="{{ route('transfers.index') }}" class="btn btn-outline-secondary">Cancel</a>
        </div>
    </form>
@endsection

@push('scripts')
    <script>
        (function() {
            const STOCK = @json($stockMap); // { productId: { branchId: qty } }
            const WSTOCK = @json($warehouseStock); // { productId: { warehouseId: qty } }
            const WAREHOUSES = @json($warehouses); // [{ id, name, branch_id }]
            const BRANCHES = @json($branches->map(fn($b) => ['id' => $b->id, 'name' => $b->name])->values());
            const PRODUCTS = @json($productMap); // { productId: { code, name } }
            const MY_BRANCH = @json($myBranchId);
            const OLD = {
                from: @json((string) old('from_branch_id', $prefill['from_branch_id'])),
                fromWh: @json((string) old('from_warehouse_id')),
                toWh: @json((string) old('to_warehouse_id')),
                items: @json($oldItems),
            };

            const $internal = $('#internal');
            const $to = $('#to_branch_id'); // admin only
            const $from = $('#from_branch_id');
            const $fromWh = $('#from_warehouse_id');
            const $toWh = $('#to_warehouse_id');
            const $add = $('#add_product');
            const tbody = document.getElementById('items');

            const num = (n) => Math.round(n * 100) / 100;
            const esc = (s) => {
                const d = document.createElement('div');
                d.textContent = s;
                return d.innerHTML;
            };
            const isInternal = () => $internal.is(':checked');
            const toBranch = () => (MY_BRANCH ? String(MY_BRANCH) : String($to.val() || ''));
            const fromBranch = () => (isInternal() ? toBranch() : String($from.val() || ''));
            const branchName = (id) => (BRANCHES.find((b) => String(b.id) === String(id)) || {}).name || '';
            const warehousesOf = (branch) => WAREHOUSES.filter((w) => String(w.branch_id) === String(branch));

            // how many the giving side has: the chosen warehouse (internal) or the whole giving branch
            function available(pid) {
                if (isInternal()) return Number(((WSTOCK[pid] || {})[$fromWh.val()]) || 0);
                return Number(((STOCK[pid] || {})[fromBranch()]) || 0);
            }

            /* ---------- the selects ---------- */
            function fillFrom() {
                const keep = $from.val() || OLD.from;
                $from.empty().append(new Option('-- Select branch --', '', false, false));
                BRANCHES.forEach((b) => {
                    if (String(b.id) === toBranch()) return; // the receiving branch cannot give (not internal)
                    $from.append(new Option(b.name, b.id, false, String(b.id) === String(keep)));
                });
                $from.trigger('change.select2');
            }

            function fillWarehouses() {
                const list = warehousesOf(toBranch());
                const keepTo = $toWh.val() || OLD.toWh;
                const keepFrom = $fromWh.val() || OLD.fromWh;

                [
                    [$toWh, keepTo],
                    [$fromWh, keepFrom]
                ].forEach(function(pair) {
                    const $s = pair[0],
                        keep = pair[1];
                    $s.empty().append(new Option('-- Select warehouse --', '', false, false));
                    list.forEach((w) => $s.append(new Option(w.name, w.id, false, String(w.id) === String(
                        keep))));
                });

                syncExclusion();
                $toWh.trigger('change.select2');
                $fromWh.trigger('change.select2');
            }

            // internal: the warehouse that gives cannot also be the one that receives
            function syncExclusion() {
                $toWh.find('option').prop('disabled', false);
                $fromWh.find('option').prop('disabled', false);
                if (!isInternal()) return;

                if ($fromWh.val() && $fromWh.val() === $toWh.val()) $toWh.val('');
                if ($fromWh.val()) $toWh.find('option[value="' + $fromWh.val() + '"]').prop('disabled', true);
                if ($toWh.val()) $fromWh.find('option[value="' + $toWh.val() + '"]').prop('disabled', true);
            }

            function applyMode() {
                const internal = isInternal();
                document.getElementById('fromWhBox').classList.toggle('d-none', !internal);
                $fromWh.prop('required', internal).prop('disabled', !internal);

                if (internal) {
                    // From branch = To branch (the server uses the receiving branch)
                    $from.empty().append(new Option(branchName(toBranch()) || 'Same branch as "To branch"', toBranch(),
                        true, true));
                    $from.prop('disabled', true).trigger('change.select2');
                } else {
                    $from.prop('disabled', false);
                    fillFrom();
                }

                fillWarehouses();
                render();
            }

            /* ---------- the products table ---------- */
            function addProduct(pid, qty) {
                pid = String(pid);
                if (!PRODUCTS[pid]) return;

                let tr = tbody.querySelector('tr[data-pid="' + pid + '"]');
                if (tr) {
                    const q = tr.querySelector('.row-qty');
                    q.value = num((parseFloat(q.value) || 0) + (qty || 1));
                } else {
                    const p = PRODUCTS[pid];
                    tr = document.createElement('tr');
                    tr.dataset.pid = pid;
                    tr.innerHTML =
                        '<td class="text-center text-muted fw-bold row-no"></td>' +
                        '<td><strong>[' + esc(p.code) + ']</strong> ' + esc(p.name) +
                        '<input type="hidden" name="items[' + pid + '][product_id]" value="' + pid + '"></td>' +
                        '<td class="text-end fw-bold avail"></td>' +
                        '<td><input type="number" step="0.01" min="0.01" name="items[' + pid +
                        '][quantity]" class="form-control text-end row-qty" value="' + num(qty || 1) +
                        '" required></td>' +
                        '<td class="text-center"><button type="button" class="btn btn-outline-danger btn-sm remove-row" title="Remove"><i class="fa-solid fa-trash"></i></button></td>';
                    tbody.appendChild(tr);
                }
                render();
            }

            function render() {
                const rows = tbody.querySelectorAll('tr');
                let total = 0;

                rows.forEach((tr, i) => {
                    tr.querySelector('.row-no').textContent = i + 1;

                    const have = available(tr.dataset.pid);
                    const input = tr.querySelector('.row-qty');
                    const qty = parseFloat(input.value) || 0;
                    const over = qty > have + 0.0001;

                    const cell = tr.querySelector('.avail');
                    cell.textContent = num(have);
                    cell.className = 'text-end fw-bold avail ' + (over ? 'text-danger' : have > 0 ?
                        'text-success' : 'text-muted');
                    input.classList.toggle('is-invalid', over);
                    total += qty;
                });

                document.getElementById('totalQty').textContent = num(total);
                document.getElementById('emptyHint').classList.toggle('d-none', rows.length > 0);
                document.getElementById('availHelp').textContent = isInternal() ?
                    '"Available now" = the stock of the warehouse that gives.' :
                    '"Available now" = the stock of the whole giving branch.';
            }

            /* ---------- events ---------- */
            $add.on('change', function() {
                if (!this.value) return;
                addProduct(this.value, 1);
                $add.val(null).trigger('change'); // ready for the next product
            });

            tbody.addEventListener('input', render);
            tbody.addEventListener('click', function(e) {
                const btn = e.target.closest('.remove-row');
                if (!btn) return;
                btn.closest('tr').remove();
                render();
            });

            $internal.on('change', applyMode);
            $to.on('change', applyMode);
            $from.on('change', render);
            $fromWh.on('change', function() {
                syncExclusion();
                $toWh.trigger('change.select2');
                render();
            });
            $toWh.on('change', function() {
                syncExclusion();
                $fromWh.trigger('change.select2');
            });

            document.getElementById('transferForm').addEventListener('submit', function(e) {
                const rows = Array.from(tbody.querySelectorAll('tr'));

                if (!rows.length) {
                    e.preventDefault();
                    alert('Add at least one product.');
                    return;
                }

                const over = rows.filter((tr) => (parseFloat(tr.querySelector('.row-qty').value) || 0) >
                    available(tr.dataset.pid) + 0.0001);
                if (over.length) {
                    e.preventDefault();
                    alert('Not enough stock for:\n' + over.map((tr) => '- ' + PRODUCTS[tr.dataset.pid].name +
                        ' (available ' + num(available(tr.dataset.pid)) + ')').join('\n'));
                }
            });

            /* ---------- start ---------- */
            applyMode();
            Object.keys(OLD.items).forEach((pid) => addProduct(pid, parseFloat(OLD.items[pid]) || 1));
        })();
    </script>
@endpush
