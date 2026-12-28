@extends('layouts.app')
@section('title', 'Edit Purchase - Store Manager')
@section('content')
    @php
        // existing items as  product_id => [cost, quantity]  (old() wins after a failed submit)
        $existingItems = $purchase->items->mapWithKeys(fn ($i) => [
            $i->product_id => ['cost' => $i->cost, 'quantity' => $i->quantity],
        ])->toArray();
        $rows = old('items', $existingItems);
    @endphp

    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h3 class="fw-bold text-dark mb-0">Edit Purchase</h3>
            <span class="text-muted">{{ $purchase->reference_no }}</span>
        </div>
        <a href="{{ route('purchases.index') }}" class="btn btn-outline-secondary">
            <i class="fa-solid fa-arrow-left me-1"></i> Back to Purchases
        </a>
    </div>

    @if ($errors->any())
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <i class="fa-solid fa-triangle-exclamation me-2"></i><strong>Validation Errors:</strong>
            <ul class="mt-1 mb-0 ps-3">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif
    @if (session('error'))
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <i class="fa-solid fa-circle-xmark me-2"></i><strong>Could not save:</strong> {{ session('error') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    <div class="card border-0 p-4 shadow-sm" style="overflow: visible !important">
        <form action="{{ route('purchases.update', $purchase->id) }}" method="POST" id="purchaseForm">
            @csrf
            @method('PUT')

            <div class="row g-3 mb-4">
                <div class="col-md-4">
                    <label class="form-label fw-bold">Branch <span class="text-danger">*</span></label>
                    <select class="js-example-basic-single form-select" name="branch_id" required>
                        <option value="">-- Select Branch --</option>
                        @foreach ($branches as $branch)
                            <option
                                value="{{ $branch->id }}"
                                {{ old('branch_id', $purchase->branch_id) == $branch->id ? 'selected' : '' }}
                            >
                                {{ $branch->name }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label fw-bold">Warehouse <span class="text-danger">*</span></label>
                    <select class="js-example-basic-single form-select" name="warehouse_id" id="warehouse_id" required>
                        <option value="">-- Select Warehouse --</option>
                    </select>
                    <div class="form-text">The goods of this purchase are stored in this warehouse.</div>
                </div>
                <div class="col-md-4">
                    <label class="form-label fw-bold">Supplier <span class="text-danger">*</span></label>
                    <select class="js-example-basic-single form-select" name="supplier_id" required>
                        <option value="">-- Select Supplier --</option>
                        @foreach ($suppliers as $supplier)
                            <option
                                value="{{ $supplier->id }}"
                                {{ old('supplier_id', $purchase->supplier_id) == $supplier->id ? 'selected' : '' }}
                            >
                                {{ $supplier->name }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label fw-bold">Purchase Date <span class="text-danger">*</span></label>
                    <input
                        type="datetime-local"
                        name="date"
                        class="form-control"
                        value="{{ old('date', \Carbon\Carbon::parse($purchase->date)->format('Y-m-d\TH:i')) }}"
                        required
                    />
                </div>
            </div>

            <div class="position-relative mb-4" style="z-index: 1050">
                <label for="product_search" class="form-label fw-bold">Add Products</label>
                <div
                    class="input-group"
                    style="height: 50px; box-shadow: 0px 0px 0px 3px gray; padding: 3px; border-radius: 5px"
                >
                    <span class="input-group-text border-end-0 bg-white"
                        ><i class="fa-solid fa-magnifying-glass text-muted"></i
                    ></span>
                    <input
                        type="text"
                        id="product_search"
                        class="form-control border-start-0 ps-0"
                        placeholder="Please select Branch & Supplier first..."
                        autocomplete="off"
                        disabled
                    />
                </div>

                <div
                    id="autocomplete_results"
                    class="mt-1 w-100 rounded border bg-white shadow-lg"
                    style="
                        display: none;
                        position: absolute;
                        top: 100%;
                        left: 0;
                        right: 0;
                        z-index: 9999;
                        max-height: 250px;
                        overflow-y: auto;
                    "
                >
                    @foreach ($products as $product)
                        <div
                            class="search-item border-bottom d-flex justify-content-between align-items-center p-3"
                            style="cursor: pointer"
                            data-id="{{ $product->id }}"
                            data-name="{{ $product->name }}"
                            data-code="{{ $product->code }}"
                            data-cost="{{ $product->cost }}"
                        >
                            <div>
                                <strong class="text-primary">[{{ $product->code }}]</strong>
                                <span class="fw-bold text-dark me-2">{{ $product->name }}</span>
                                <small class="text-muted">({{ $product->category->name ?? 'N/A' }})</small>
                            </div>
                            <div>
                                <span class="badge bg-secondary">Stock: {{ $product->quantity }}</span>
                                <span class="badge bg-success ms-1">${{ number_format($product->cost, 2) }}</span>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>

            <div class="table-responsive mb-4">
                <table class="table-bordered table-hover mb-0 table align-middle" id="purchase_table">
                    <thead class="table-light">
                        <tr>
                            <th style="width: 5%" class="text-center">NO</th>
                            <th style="width: 35%">Product (Code - Name)</th>
                            <th style="width: 15%" class="text-end">Cost ($)</th>
                            <th style="width: 15%" class="text-center">Quantity</th>
                            <th style="width: 15%" class="text-end">Subtotal ($)</th>
                            <th style="width: 10%" class="text-center">Action</th>
                        </tr>
                    </thead>
                    <tbody id="purchase_entries"></tbody>
                    <tfoot class="table-light fw-bold">
                        <tr>
                            <td colspan="4" class="text-uppercase text-end">Grand Total ($):</td>
                            <td id="grand_total_display" class="text-primary fs-5 text-end">0.00</td>
                            <td></td>
                        </tr>
                    </tfoot>
                </table>
            </div>

            <div class="d-flex gap-2">
                <button type="submit" class="btn btn-primary px-4">
                    <i class="fa-solid fa-floppy-disk me-1"></i> Update Purchase
                </button>
                <a href="{{ route('purchases.index') }}" class="btn btn-outline-danger px-4">Cancel</a>
            </div>
        </form>
    </div>

    <!-- Edit Cost & Quantity Modal -->
    <div class="modal fade" id="editModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title fw-bold">Edit Item Details</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" id="edit_row_id" />
                    <div class="row align-items-center mb-3">
                        <div class="col-md-2">
                            <label for="edit_qty" class="form-label fw-semibold mb-0">Quantity</label>
                        </div>
                        <div class="col-md-10">
                            <input type="number" step="1" min="1" id="edit_qty" class="form-control" required />
                        </div>
                    </div>
                    <div class="row align-items-center mb-3">
                        <div class="col-md-2">
                            <label for="edit_cost" class="form-label fw-semibold mb-0">Cost ($)</label>
                        </div>
                        <div class="col-md-10">
                            <input type="number" step="0.01" id="edit_cost" class="form-control" required />
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                    <button type="button" class="btn btn-primary" id="save_modal_changes">Save changes</button>
                </div>
            </div>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const branchSelect = document.querySelector('select[name="branch_id"]');
            const supplierSelect = document.querySelector('select[name="supplier_id"]');
            const input = document.getElementById('product_search');
            const results = document.getElementById('autocomplete_results');
            const entriesBody = document.getElementById('purchase_entries');
            const grandTotalDisplay = document.getElementById('grand_total_display');
            const searchItems = document.querySelectorAll('.search-item');

            const editModal = new bootstrap.Modal(document.getElementById('editModal'));
            const editRowIdInput = document.getElementById('edit_row_id');
            const editQtyInput = document.getElementById('edit_qty');
            const editCostInput = document.getElementById('edit_cost');

            function toggleSearchState() {
                const ok = branchSelect.value.trim() !== '' && supplierSelect.value.trim() !== '';
                input.disabled = !ok;
                if (ok) {
                    input.placeholder = 'Please type product code or name...';
                } else {
                    input.value = '';
                    results.style.display = 'none';
                    input.placeholder = 'Please select Branch & Supplier first...';
                }
            }
            branchSelect.addEventListener('change', toggleSearchState);
            supplierSelect.addEventListener('change', toggleSearchState);
            if (window.jQuery) {
                window
                    .jQuery('select[name="branch_id"], select[name="supplier_id"]')
                    .on('change select2:select select2:clear', toggleSearchState);
            }
            toggleSearchState();

            // live search
            input.addEventListener('input', function () {
                const text = this.value.toLowerCase().trim();
                let matches = 0;
                if (text.length > 0) {
                    searchItems.forEach((item) => {
                        const hit =
                            String(item.dataset.code || '')
                                .toLowerCase()
                                .includes(text) ||
                            String(item.dataset.name || '')
                                .toLowerCase()
                                .includes(text);
                        item.style.setProperty('display', hit ? 'flex' : 'none', 'important');
                        if (hit) matches++;
                    });
                    results.style.display = matches > 0 ? 'block' : 'none';
                } else {
                    results.style.display = 'none';
                }
            });

            // add a row (or +1 when the product is already in the table)
            function addRow(id, code, name, cost) {
                const existing = document.getElementById('row_item_' + id);
                if (existing) {
                    const q = existing.querySelector('.row-qty');
                    q.value = (parseInt(q.value) || 0) + 1;
                    calculateRowSubtotal(existing);
                    return existing;
                }
                const tr = document.createElement('tr');
                tr.id = 'row_item_' + id;
                tr.innerHTML = `
                    <td class="row-number text-center align-middle fw-bold text-muted"></td>
                    <td class="align-middle">
                        <strong>[${code}]</strong> ${name}
                        <input type="hidden" name="items[${id}][product_id]" value="${id}">
                    </td>
                    <td class="align-middle">
                        <div class="d-flex align-items-center gap-2">
                            <button type="button" class="btn btn-sm btn-outline-primary btn-edit-modal" title="Edit Details">
                                <i class="fa-solid fa-pen-to-square"></i>
                            </button>
                            <input type="number" step="0.01" min="0" name="items[${id}][cost]" class="form-control text-end row-cost" value="${cost.toFixed(2)}" required>
                        </div>
                    </td>
                    <td class="align-middle">
                        <input type="number" name="items[${id}][quantity]" class="form-control text-center row-qty" value="1" min="1" required>
                    </td>
                    <td class="align-middle text-end row-subtotal fw-bold">${cost.toFixed(2)}</td>
                    <td class="text-center align-middle">
                        <button type="button" class="btn btn-outline-danger btn-sm delete-row"><i class="fa-solid fa-trash"></i></button>
                    </td>`;
                entriesBody.appendChild(tr);
                recalculateRowNumbers();
                calculateGrandTotal();
                return tr;
            }

            searchItems.forEach((item) => {
                item.addEventListener('click', function () {
                    input.value = '';
                    results.style.display = 'none';
                    addRow(this.dataset.id, this.dataset.code, this.dataset.name, parseFloat(this.dataset.cost) || 0);
                });
            });

            entriesBody.addEventListener('input', function (e) {
                if (e.target.classList.contains('row-cost') || e.target.classList.contains('row-qty')) {
                    calculateRowSubtotal(e.target.closest('tr'));
                }
            });

            entriesBody.addEventListener('click', function (e) {
                const del = e.target.closest('.delete-row');
                if (del) {
                    del.closest('tr').remove();
                    recalculateRowNumbers();
                    calculateGrandTotal();
                    return;
                }
                const edit = e.target.closest('.btn-edit-modal');
                if (edit) {
                    const row = edit.closest('tr');
                    editRowIdInput.value = row.id;
                    editQtyInput.value = row.querySelector('.row-qty').value;
                    editCostInput.value = row.querySelector('.row-cost').value;
                    editModal.show();
                }
            });

            document.getElementById('save_modal_changes').addEventListener('click', function () {
                const row = document.getElementById(editRowIdInput.value);
                if (!row) return;
                row.querySelector('.row-qty').value = parseInt(editQtyInput.value) || 1;
                row.querySelector('.row-cost').value = (parseFloat(editCostInput.value) || 0).toFixed(2);
                calculateRowSubtotal(row);
                editModal.hide();
            });

            document.addEventListener('click', function (e) {
                if (!e.target.closest('#product_search') && !e.target.closest('#autocomplete_results')) {
                    results.style.display = 'none';
                }
            });

            function calculateRowSubtotal(row) {
                const qty = parseFloat(row.querySelector('.row-qty').value) || 0;
                const cost = parseFloat(row.querySelector('.row-cost').value) || 0;
                row.querySelector('.row-subtotal').textContent = (qty * cost).toFixed(2);
                calculateGrandTotal();
            }
            function calculateGrandTotal() {
                let total = 0;
                document.querySelectorAll('.row-subtotal').forEach((c) => (total += parseFloat(c.textContent) || 0));
                grandTotalDisplay.textContent = total.toFixed(2);
            }
            function recalculateRowNumbers() {
                document.querySelectorAll('.row-number').forEach((c, i) => (c.textContent = i + 1));
            }

            document.getElementById('purchaseForm').addEventListener('submit', function (e) {
                if (entriesBody.querySelectorAll('tr').length === 0) {
                    e.preventDefault();
                    alert('Please add at least one product before saving.');
                }
            });

            // pre-fill the table with the items already saved in this purchase
            const rows = @json($rows);
            Object.keys(rows).forEach(function (pid) {
                const src = document.querySelector('.search-item[data-id="' + pid + '"]');
                if (!src) return;
                const tr = addRow(pid, src.dataset.code, src.dataset.name, parseFloat(rows[pid].cost) || 0);
                tr.querySelector('.row-cost').value = (parseFloat(rows[pid].cost) || 0).toFixed(2);
                tr.querySelector('.row-qty').value = parseInt(rows[pid].quantity) || 1;
                calculateRowSubtotal(tr);
            });
        });
    </script>
    @push('scripts')
        <script>
            // the warehouse list follows the branch: only the warehouses of the chosen branch
            (function () {
                const WAREHOUSES = @json($warehouses);
                const $branch = $('select[name="branch_id"]');
                const $wh = $('#warehouse_id');
                const wanted = @json((string) old('warehouse_id', $purchase->warehouse_id));

                function fillWarehouses() {
                    const branch = String($branch.val() || '');
                    const keep = $wh.val() || wanted;
                    const list = WAREHOUSES.filter((w) => String(w.branch_id) === branch);

                    $wh.empty().append(new Option('-- Select Warehouse --', '', false, false));
                    list.forEach((w) => $wh.append(new Option(w.name, w.id, false, String(w.id) === String(keep))));
                    if (list.length === 1 && !$wh.val()) $wh.val(list[0].id);
                    $wh.trigger('change.select2');
                }

                $branch.on('change select2:select select2:clear', fillWarehouses);
                fillWarehouses();
            })();
        </script>
    @endpush
@endsection
