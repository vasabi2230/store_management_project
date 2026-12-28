@extends('layouts.app')

@section('title', 'Add Sales - Store Manager')

@section('content')
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h3 class="fw-bold text-dark">Add New Sale</h3>
        <a href="{{ route('sales.index') }}" class="btn btn-outline-secondary">
            <i class="fa-solid fa-arrow-left me-1"></i> Back to Sales
        </a>
    </div>

    <div class="row">
        <div class="col-md-12">
            <!-- Validation Error Display -->
            {{-- @if($errors->any())
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <i class="fa-solid fa-triangle-exclamation me-2"></i>
                <strong>Validation Errors:</strong>
                <ul class="mb-0 mt-1 ps-3">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        @endif

        <!-- Server / Database Error Display -->
        {{-- @if(session('error'))
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <i class="fa-solid fa-circle-xmark me-2"></i>
                <strong>Could not save:</strong> {{ session('error') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        @endif --}}

            {{-- @if(session('success'))
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <i class="fa-solid fa-circle-check me-2"></i> {{ session('success') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        @endif --}}

            <div class="card border-0 p-4 shadow-sm" style="overflow: visible !important">
                <form action="{{ route('sales.store') }}" method="POST" id="saleForm">
                    @csrf
                    <div class="row g-3 mb-3">
                        <div class="col-md-4">
                            <label for="reference_no" class="form-label fw-bold"
                                >Reference No <span class="text-danger">*</span></label>
                            <input
                                type="text"
                                name="reference_no"
                                class="form-control"
                                value="{{ old('reference_no', $referenceNo) }}"
                                required
                            />
                        </div>
                    </div>
                    <!-- Branch, Customer & Date Row -->
                    <div class="row g-3 mb-4">
                        <div class="col-md-4">
                            <label class="form-label fw-bold">Branch <span class="text-danger">*</span></label>
                            @if ($myBranchId)
                                {{-- a staff member always sells from the stock of his own branch --}}
                                <input type="text" class="form-control" value="{{ $branchNames[$myBranchId] ?? '' }}" disabled />
                                <input type="hidden" name="branch_id" value="{{ $myBranchId }}" />
                                <div class="form-text">You sell from the stock of your own branch.</div>
                            @else
                                <select class="js-example-basic-single form-select" name="branch_id" required>
                                    <option value="">-- Select Branch --</option>
                                    @foreach ($branches ?? [] as $branch)
                                        <option
                                            value="{{ $branch->id }}"
                                            {{ old('branch_id') == $branch->id ? 'selected' : '' }}
                                        >
                                            {{ $branch->name }}
                                        </option>
                                    @endforeach
                                </select>
                            @endif
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-bold">Customer <span class="text-danger">*</span></label>
                            <select class="js-example-basic-single form-select" name="customer_id" required>
                                <option value="">-- Select Customer --</option>
                                @foreach ($customers ?? [] as $customer)
                                    <option
                                        value="{{ $customer->id }}"
                                        {{ old('customer_id') == $customer->id ? 'selected' : '' }}
                                    >
                                        {{ $customer->name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-bold">Sale Date <span class="text-danger">*</span></label>
                            <input
                                type="datetime-local"
                                name="date"
                                class="form-control"
                                value="{{ old('date', date('Y-m-d\TH:i')) }}"
                                required
                            />
                        </div>
                    </div>

                    {{-- red box: a product is out of stock in this branch -> shows the other branches + "Request transfer" --}}
                    <div id="stockAlert" class="d-none"></div>

                    <!-- 1. Search Box & Dropdown Container -->
                    <div class="position-relative mb-4" style="z-index: 1050">
                        <label for="product_search" class="form-label fw-bold">Add Product</label>
                        <div
                            class="input-group"
                            style="height: 50px; box-shadow: 0px 0px 0px 3px gray; padding: 3px; border-radius: 5px"
                        >
                            <span class="input-group-text border-end-0 bg-white">
                                <i class="fa-solid fa-magnifying-glass text-muted"></i>
                            </span>
                            <input
                                type="text"
                                id="product_search"
                                class="form-control border-start-0 ps-0"
                                placeholder="Please select Branch & Customer first..."
                                autocomplete="off"
                                disabled
                            />
                        </div>

                        <!-- Custom Dropdown Results -->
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
                            {{-- every product is listed: the badge shows the stock of the branch that is selling (JavaScript) --}}
                            @foreach (collect($products ?? []) as $product)
                                @php $catName = $product->category->name ?? 'N/A'; @endphp
                                <div
                                    class="search-item border-bottom d-flex justify-content-between align-items-center p-3"
                                    style="cursor: pointer"
                                    data-id="{{ $product->id }}"
                                    data-name="{{ $product->name }}"
                                    data-code="{{ $product->code }}"
                                    data-unit="{{ $product->unit->name ?? '' }}"
                                    data-price="{{ $product->price }}"
                                >
                                    <div>
                                        <strong class="text-primary">[{{ $product->code }}]</strong>
                                        <span class="fw-bold text-dark me-2">{{ $product->name }}</span>
                                        <small class="text-muted">({{ $catName }})</small>
                                        <small> - </small>
                                        <small class="text-muted">({{ $product->unit->name ?? 'N/A' }})</small>
                                    </div>
                                    <div>
                                        <span class="badge bg-secondary stock-badge">Stock: ...</span>
                                        <span class="badge bg-success ms-1">${{ number_format($product->price, 2) }}</span>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>

                    <!-- 2. Dynamic Table -->
                    <div class="table-responsive mb-4">
                        <table class="table-bordered table-hover mb-0 table align-middle" id="sale_table">
                            <thead class="table-light">
                                <tr>
                                    <th style="width: 5%" class="text-center">NO</th>
                                    <th style="width: 35%">Product (Code - Name)</th>
                                    <th style="width: 15%" class="text-end">Price ($)</th>
                                    <th style="width: 15%" class="text-center">Quantity</th>
                                    <th style="width: 15%" class="text-end">Subtotal ($)</th>
                                    <th style="width: 10%" class="text-center">Action</th>
                                </tr>
                            </thead>
                            <tbody id="sale_entries">
                                <!-- Dynamic rows appended here -->
                            </tbody>
                            <tfoot class="table-light fw-bold">
                                <tr>
                                    <td colspan="4" class="text-uppercase text-end">Total ($):</td>
                                    <td id="total_display" class="text-primary fs-5 text-end">0.00</td>
                                    <td></td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>

                    <!-- 3. Paid / Discount (only ONE of the two discounts) / Shipping -->
                    <div class="row g-3 mb-2">
                        <div class="col-md-3">
                            <label for="paid_amount" class="form-label fw-bold"
                                >Paid Amount ($) <span class="text-danger">*</span></label>
                            <input
                                type="number"
                                step="0.01"
                                min="0"
                                name="paid_amount"
                                id="paid_amount"
                                class="form-control"
                                value="{{ old('paid_amount', 0) }}"
                            />
                        </div>
                        <div class="col-md-3">
                            <label for="discount_percent" class="form-label fw-bold">Discount (%)</label>
                            <select name="discount_percent" id="discount_percent" class="form-select">
                                <option value="0">-- No discount --</option>
                                @foreach ([10, 20, 30, 40, 50, 60, 70, 80, 90, 100] as $percent)
                                    <option
                                        value="{{ $percent }}"
                                        {{ old('discount_percent') == $percent ? 'selected' : '' }}
                                    >
                                        {{ $percent }}%
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label for="discount_dollar" class="form-label fw-bold">Discount ($)</label>
                            <input
                                type="number"
                                step="0.01"
                                min="0"
                                name="discount_dollar"
                                id="discount_dollar"
                                class="form-control"
                                value="{{ old('discount_dollar', 0) }}"
                            />
                        </div>
                        <div class="col-md-3">
                            <label for="shipping" class="form-label fw-bold">Shipping ($)</label>
                            <input
                                type="number"
                                step="0.01"
                                min="0"
                                name="shipping"
                                id="shipping"
                                class="form-control"
                                value="{{ old('shipping', 0) }}"
                            />
                        </div>
                    </div>

                    <!-- shows up when BOTH discounts are used -->
                    <div id="discount_warning" class="alert alert-danger d-none py-2" role="alert">
                        <i class="fa-solid fa-triangle-exclamation me-2"></i>
                        You can use only one discount. Choose Discount (%) <strong>or</strong> Discount ($), not both.
                    </div>

                    <!-- 4. Note + live summary -->
                    <div class="row g-3 mt-1 mb-4">
                        <div class="col-md-6">
                            <label for="note" class="form-label fw-bold">Note</label>
                            <textarea
                                name="note"
                                id="note"
                                class="form-control"
                                style="min-height: 140px"
                                rows="3"
                            >{{ old('note') }}</textarea>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-bold">Summary</label>
                            <div class="bg-light rounded border p-3">
                                <div class="d-flex justify-content-between mb-1">
                                    <span class="text-muted">Total</span>
                                    <span id="sum_total">0.00</span>
                                </div>
                                <div class="d-flex justify-content-between mb-1">
                                    <span class="text-muted">Discount</span>
                                    <span id="sum_discount" class="text-danger">- 0.00</span>
                                </div>
                                <div class="d-flex justify-content-between mb-1">
                                    <span class="text-muted">Shipping</span>
                                    <span id="sum_shipping">+ 0.00</span>
                                </div>
                                <hr class="my-2" />
                                <div class="d-flex justify-content-between fw-bold fs-5">
                                    <span>Grand Total ($)</span>
                                    <span id="sum_grand" class="text-primary">0.00</span>
                                </div>
                                <div class="d-flex justify-content-between mt-2">
                                    <span class="text-muted">Balance ($)</span>
                                    <span id="sum_balance" class="fw-bold">0.00</span>
                                </div>
                                <div class="d-flex justify-content-between align-items-center mt-2">
                                    <span class="text-muted">Payment Status</span>
                                    <span id="payment_status_badge" class="badge bg-danger fs-6 px-3 py-2"
                                        >Pending</span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="d-flex gap-2">
                        <button type="submit" class="btn btn-primary px-4">
                            <i class="fa-solid fa-floppy-disk me-1"></i> Complete Sale
                        </button>
                        <a href="{{ route('sales.index') }}" class="btn btn-outline-danger px-4">Cancel</a>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Edit Price & Quantity Modal -->
    <div class="modal fade" id="editModal" tabindex="-1" aria-labelledby="editModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title fw-bold" id="editModalLabel">Edit Item Details</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" id="edit_row_id" />
                    <div class="row align-items-center mb-3">
                        <div class="col-md-2">
                            <label for="edit_qty" class="form-label fw-semibold mb-0"
                                >Quantity <span class="text-danger">*</span></label>
                        </div>
                        <div class="col-md-10">
                            <input
                                type="number"
                                step="1"
                                min="1"
                                id="edit_qty"
                                class="form-control"
                                placeholder="1"
                                required
                            />
                        </div>
                    </div>
                    <div class="row align-items-center mb-3">
                        <div class="col-md-2">
                            <label for="edit_price" class="form-label fw-semibold mb-0"
                                >Price ($) <span class="text-danger">*</span></label>
                        </div>
                        <div class="col-md-10">
                            <input
                                type="number"
                                step="0.01"
                                id="edit_price"
                                class="form-control text-start"
                                placeholder="0.00"
                                required
                            />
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
            const customerSelect = document.querySelector('select[name="customer_id"]');
            const input = document.getElementById('product_search');
            const results = document.getElementById('autocomplete_results');
            const entriesBody = document.getElementById('sale_entries');
            const totalDisplay = document.getElementById('total_display');
            const searchItems = document.querySelectorAll('.search-item');

            // ---- stock of the branch that is selling ----
            const STOCK = @json($stockMap);                 // { productId: { branchId: quantity } }
            const BRANCHES = @json($branchNames);           // { branchId: name }
            const MY_BRANCH = @json($myBranchId);           // staff: his branch. admin: null (he chooses)
            const CAN_TRANSFER = @json(auth()->user()->can('transfers.create'));
            const TRANSFER_URL = @json(route('transfers.create'));
            const alertBox = document.getElementById('stockAlert');

            const currentBranch = () => (MY_BRANCH ? String(MY_BRANCH) : branchSelect ? String(branchSelect.value || '') : '');
            const stockOf = (pid) => Number((STOCK[pid] || {})[currentBranch()] || 0);
            const esc = (s) => {
                const d = document.createElement('div');
                d.textContent = s;
                return d.innerHTML;
            };

            // Paid / discount / shipping / summary elements
            const paidInput = document.getElementById('paid_amount');
            const percentSelect = document.getElementById('discount_percent');
            const dollarInput = document.getElementById('discount_dollar');
            const shippingInput = document.getElementById('shipping');
            const discountWarning = document.getElementById('discount_warning');
            const sumTotal = document.getElementById('sum_total');
            const sumDiscount = document.getElementById('sum_discount');
            const sumShipping = document.getElementById('sum_shipping');
            const sumGrand = document.getElementById('sum_grand');
            const sumBalance = document.getElementById('sum_balance');
            const statusBadge = document.getElementById('payment_status_badge');

            // Modal elements
            const editModalEl = document.getElementById('editModal');
            const editModal = new bootstrap.Modal(editModalEl);
            const editRowIdInput = document.getElementById('edit_row_id');
            const editQtyInput = document.getElementById('edit_qty');
            const editPriceInput = document.getElementById('edit_price');
            const saveModalBtn = document.getElementById('save_modal_changes');

            const fmt = (n) => (Math.round(n * 100) / 100).toFixed(2);

            function toggleSearchState() {
                const branchSelected = currentBranch() !== '';
                const customerSelected = customerSelect && customerSelect.value.trim() !== '';

                if (branchSelected && customerSelected) {
                    input.disabled = false;
                    input.placeholder = 'Please type product code or name...';
                } else {
                    input.disabled = true;
                    input.value = '';
                    results.style.display = 'none';
                    input.placeholder = 'Please select Branch & Customer first...';
                }
            }

            if (branchSelect) branchSelect.addEventListener('change', toggleSearchState);
            if (customerSelect) customerSelect.addEventListener('change', toggleSearchState);

            if (window.jQuery) {
                window
                    .jQuery('select[name="branch_id"], select[name="customer_id"]')
                    .on('change select2:select select2:clear', function () {
                        toggleSearchState();
                    });
            }

            toggleSearchState();

            /* ---------- stock badges + the "out of stock" red box ---------- */
            function refreshStockBadges() {
                searchItems.forEach((item) => {
                    const qty = stockOf(item.dataset.id);
                    const badge = item.querySelector('.stock-badge');
                    if (badge) {
                        badge.textContent = qty > 0 ? 'Stock: ' + qty : 'Out of stock';
                        badge.className = 'badge stock-badge ' + (qty > 0 ? 'bg-secondary' : 'bg-danger');
                    }
                    item.classList.toggle('out-of-stock', qty <= 0);
                    item.style.opacity = qty > 0 ? '' : '.65';
                });
            }

            function hideStockAlert() {
                alertBox.className = 'd-none';
                alertBox.innerHTML = '';
            }

            // not enough stock in THIS branch: say it, show who has it, and offer the transfer request
            function showStockAlert(id, name, wanted) {
                const here = stockOf(id);
                const mine = BRANCHES[currentBranch()] || 'this branch';
                const others = Object.keys(STOCK[id] || {})
                    .filter((b) => String(b) !== currentBranch() && Number(STOCK[id][b]) > 0)
                    .map((b) => ({ id: b, name: BRANCHES[b] || '#' + b, qty: Number(STOCK[id][b]) }));

                let html = '<div class="d-flex align-items-start gap-2"><i class="fa-solid fa-triangle-exclamation mt-1"></i><div class="flex-grow-1">';
                html += '<strong>' + esc(name) + '</strong> ' + (here > 0
                    ? 'has only <strong>' + here + '</strong> left in <strong>' + esc(mine) + '</strong> (you need ' + wanted + ').'
                    : 'is <strong>out of stock</strong> in <strong>' + esc(mine) + '</strong>.');

                if (others.length) {
                    html += '<div class="mt-2">Available in other branches:</div><ul class="mb-1">';
                    others.forEach((o) => {
                        const url = TRANSFER_URL + '?product_id=' + id + '&quantity=' + Math.max(wanted - here, 1)
                            + '&from_branch_id=' + o.id + (MY_BRANCH ? '' : '&to_branch_id=' + currentBranch());
                        html += '<li>' + esc(o.name) + ': <strong>' + o.qty + '</strong>'
                            + (CAN_TRANSFER ? ' <a class="btn btn-sm btn-outline-danger ms-2 py-0" target="_blank" href="' + url + '">Request transfer</a>' : '')
                            + '</li>';
                    });
                    html += '</ul>';
                    if (!CAN_TRANSFER) html += '<div class="small">Ask the admin to request a transfer for you.</div>';
                } else {
                    html += '<div class="mt-1">No other branch has this product either.</div>';
                }

                html += '</div><button type="button" class="btn-close" aria-label="Close"></button></div>';
                alertBox.className = 'alert alert-danger mb-3';
                alertBox.innerHTML = html;
                alertBox.querySelector('.btn-close').addEventListener('click', hideStockAlert);
                alertBox.scrollIntoView({ behavior: 'smooth', block: 'center' });
            }

            // the admin changed the branch: the stock is different, so the added products are cleared
            let lastBranch = currentBranch();
            function onBranchChange() {
                if (currentBranch() === lastBranch) return;

                if (entriesBody.querySelectorAll('tr').length) {
                    if (!confirm('Every branch has its own stock, so the products you added will be removed. Continue?')) {
                        if (branchSelect) {
                            branchSelect.value = lastBranch;
                            if (window.jQuery) window.jQuery(branchSelect).trigger('change.select2');
                        }
                        return;
                    }
                    entriesBody.innerHTML = '';
                    recalculateRowNumbers();
                    calculateTotal();
                }

                lastBranch = currentBranch();
                hideStockAlert();
                refreshStockBadges();
            }

            if (branchSelect) {
                branchSelect.addEventListener('change', onBranchChange);
                if (window.jQuery) window.jQuery(branchSelect).on('select2:select select2:clear', onBranchChange);
            }
            refreshStockBadges();

            // 1. Live Search Logic
            input.addEventListener('input', function () {
                const text = this.value.toLowerCase().trim();
                let matches = 0;

                if (text.length > 0) {
                    searchItems.forEach((item) => {
                        const code = String(item.dataset.code || '').toLowerCase();
                        const unit= String(item.dataset.unit || '').toLowerCase();
                        const name = String(item.dataset.name || '').toLowerCase();

                        if (code.includes(text) || name.includes(text)) {
                            item.style.setProperty('display', 'flex', 'important');
                            matches++;
                        } else {
                            item.style.setProperty('display', 'none', 'important');
                        }
                    });

                    results.style.display = matches > 0 ? 'block' : 'none';
                } else {
                    results.style.display = 'none';
                }
            });

            // 2. Add Row on Search Click
            searchItems.forEach((item) => {
                item.addEventListener('click', function () {
                    const id = this.dataset.id;
                    const code = this.dataset.code;
                    const unit = this.dataset.unit;
                    const name = this.dataset.name;
                    const price = parseFloat(this.dataset.price) || 0;
                    const stock = stockOf(id);

                    input.value = '';
                    results.style.display = 'none';

                    // out of stock in this branch: cannot be sold here (but it can be requested from another branch)
                    if (stock <= 0) {
                        showStockAlert(id, name, 1);
                        return;
                    }

                    const existingRow = document.getElementById(`row_item_${id}`);
                    if (existingRow) {
                        const qtyInput = existingRow.querySelector('.row-qty');
                        const next = parseInt(qtyInput.value || 0) + 1;
                        if (next > stock) {
                            showStockAlert(id, name, next);
                            return;
                        }
                        qtyInput.value = next;
                        calculateRowSubtotal(existingRow);
                        return;
                    }

                    const tr = document.createElement('tr');
                    tr.className = 'sale-row';
                    tr.id = `row_item_${id}`;
                    tr.dataset.stock = stock; // remember the stock of this product
                    tr.dataset.name = name;

                    tr.innerHTML = `
                        <td class="row-number text-center align-middle fw-bold text-muted"></td>
                        <td class="align-middle">
                            <strong>[${code}]</strong> ${name} ${unit ? '<small class="text-muted">(' + unit + ')</small>' : ''}
                            <input type="hidden" name="items[${id}][product_id]" value="${id}">
                            <input type="hidden" name="items[${id}][subtotal]" class="row-subtotal-input" value="${price.toFixed(2)}">
                        </td>
                        <td class="align-middle">
                            <div class="d-flex align-items-center gap-2">
                                <button type="button" class="btn btn-sm btn-outline-primary btn-edit-modal" title="Edit Details">
                                    <i class="fa-solid fa-pen-to-square"></i>
                                </button>
                                <input type="number" step="0.01" min="0" name="items[${id}][unit_price]" class="form-control text-end row-price" value="${price.toFixed(2)}" required readonly>
                            </div>
                        </td>
                        <td class="align-middle">
                            <input type="number" name="items[${id}][quantity]" class="form-control text-center row-qty" value="1" min="1" max="${stock}" required>
                        </td>
                        <td class="align-middle text-end row-subtotal fw-bold">
                            ${price.toFixed(2)}
                        </td>
                        <td class="text-center align-middle">
                            <button type="button" class="btn btn-outline-danger btn-sm delete-row">
                                <i class="fa-solid fa-trash"></i>
                            </button>
                        </td>
                    `;

                    entriesBody.appendChild(tr);
                    recalculateRowNumbers();
                    calculateTotal();
                });
            });

            // 3. Event Delegation
            entriesBody.addEventListener('input', function (e) {
                if (e.target.classList.contains('row-price') || e.target.classList.contains('row-qty')) {
                    const row = e.target.closest('tr');
                    if (e.target.classList.contains('row-qty')) clampQty(row);
                    calculateRowSubtotal(row);
                }
            });

            entriesBody.addEventListener('click', function (e) {
                const deleteBtn = e.target.closest('.delete-row');
                if (deleteBtn) {
                    deleteBtn.closest('tr').remove();
                    recalculateRowNumbers();
                    calculateTotal();
                    return;
                }

                const editBtn = e.target.closest('.btn-edit-modal');
                if (editBtn) {
                    const row = editBtn.closest('tr');

                    editRowIdInput.value = row.id;
                    editQtyInput.value = row.querySelector('.row-qty').value;
                    editQtyInput.max = row.dataset.stock; // the modal also has the stock limit
                    editPriceInput.value = row.querySelector('.row-price').value;

                    editModal.show();
                }
            });

            // 4. Save Modal Changes
            saveModalBtn.addEventListener('click', function () {
                const rowId = editRowIdInput.value;
                const targetRow = document.getElementById(rowId);

                if (targetRow) {
                    const newQty = parseInt(editQtyInput.value) || 1;
                    const newPrice = parseFloat(editPriceInput.value) || 0;

                    targetRow.querySelector('.row-qty').value = newQty;
                    targetRow.querySelector('.row-price').value = newPrice.toFixed(2);

                    clampQty(targetRow);
                    calculateRowSubtotal(targetRow);
                    editModal.hide();
                }
            });

            // 5. Close Dropdown on Outside Click
            document.addEventListener('click', function (e) {
                if (!e.target.closest('#product_search') && !e.target.closest('#autocomplete_results')) {
                    results.style.display = 'none';
                }
            });

            // quantity can never be more than the stock
            function clampQty(row) {
                const max = parseFloat(row.dataset.stock) || 0;
                const qtyInput = row.querySelector('.row-qty');
                if ((parseFloat(qtyInput.value) || 0) > max) {
                    const wanted = parseFloat(qtyInput.value) || 0;
                    qtyInput.value = max;
                    showStockAlert(row.id.replace('row_item_', ''), row.dataset.name, wanted);
                }
            }

            function calculateRowSubtotal(row) {
                const qty = parseFloat(row.querySelector('.row-qty').value) || 0;
                const price = parseFloat(row.querySelector('.row-price').value) || 0;
                const subtotal = qty * price;

                row.querySelector('.row-subtotal').textContent = subtotal.toFixed(2);

                // Update hidden subtotal input
                const subtotalInput = row.querySelector('.row-subtotal-input');
                if (subtotalInput) {
                    subtotalInput.value = subtotal.toFixed(2);
                }

                calculateTotal();
            }

            // total of all rows (before discount), then refresh the summary
            function calculateTotal() {
                let total = 0;
                document.querySelectorAll('.row-subtotal').forEach((cell) => {
                    total += parseFloat(cell.textContent) || 0;
                });
                totalDisplay.textContent = total.toFixed(2);
                updateSummary();
            }

            function recalculateRowNumbers() {
                document.querySelectorAll('.row-number').forEach((cell, index) => {
                    cell.textContent = index + 1;
                });
            }

            // Is the user using BOTH discounts?
            function bothDiscountsUsed() {
                return (parseFloat(percentSelect.value) || 0) > 0 && (parseFloat(dollarInput.value) || 0) > 0;
            }

            // 6. Summary: discount, grand total, balance, payment status
            //    (the server calculates the same numbers again when you save)
            function updateSummary() {
                const total = parseFloat(totalDisplay.textContent) || 0;
                const percent = parseFloat(percentSelect.value) || 0;
                const dollar = parseFloat(dollarInput.value) || 0;
                const shipping = parseFloat(shippingInput.value) || 0;
                const paid = parseFloat(paidInput.value) || 0;

                const both = bothDiscountsUsed();
                discountWarning.classList.toggle('d-none', !both);

                // while both are used we show 0 discount, because the sale cannot be saved like that
                let discount = 0;
                if (!both) {
                    discount = percent > 0 ? (total * percent) / 100 : dollar;
                }

                const grand = total - discount + shipping;
                const balance = grand - paid;

                sumTotal.textContent = fmt(total);
                sumDiscount.textContent = '- ' + fmt(discount);
                sumShipping.textContent = '+ ' + fmt(shipping);
                sumGrand.textContent = fmt(grand);
                sumBalance.textContent = fmt(balance);

                // red borders on the fields with a problem
                percentSelect.classList.toggle('is-invalid', both);
                dollarInput.classList.toggle('is-invalid', both || (!both && dollar > total + 0.005));
                paidInput.classList.toggle('is-invalid', paid > grand + 0.005);

                // payment status: pending = nothing paid, partial = some, paid = all
                let label = 'Pending',
                    cls = 'bg-danger';
                if (total > 0 && paid > 0) {
                    if (paid >= grand - 0.005) {
                        label = 'Paid';
                        cls = 'bg-success';
                    } else {
                        label = 'Partial';
                        cls = 'bg-warning text-dark';
                    }
                }
                statusBadge.textContent = label;
                statusBadge.className = 'badge fs-6 px-3 py-2 ' + cls;
            }

            paidInput.addEventListener('input', updateSummary);
            percentSelect.addEventListener('change', updateSummary);
            dollarInput.addEventListener('input', updateSummary);
            shippingInput.addEventListener('input', updateSummary);

            // 7. Block submit: empty table, quantity over stock, or both discounts used
            document.getElementById('saleForm').addEventListener('submit', function (e) {
                if (entriesBody.querySelectorAll('tr').length === 0) {
                    e.preventDefault();
                    alert('Please add at least one product before saving.');
                    return;
                }

                for (const row of entriesBody.querySelectorAll('tr')) {
                    const max = parseFloat(row.dataset.stock) || 0;
                    if ((parseFloat(row.querySelector('.row-qty').value) || 0) > max) {
                        e.preventDefault();
                        alert('Only ' + max + ' of "' + row.dataset.name + '" in stock.');
                        return;
                    }
                }

                if (bothDiscountsUsed()) {
                    e.preventDefault();
                    alert('You can use only one discount.\nChoose Discount (%) OR Discount ($), not both.');
                    dollarInput.focus();
                }
            });

            // 8. Re-add the rows after a failed submit (withInput)
            const oldItems = @json(old('items', []));
            Object.keys(oldItems).forEach(function (pid) {
                const src = document.querySelector('.search-item[data-id="' + pid + '"]');
                if (!src || src.classList.contains('out-of-stock')) return;
                src.click();
                const row = document.getElementById('row_item_' + pid);
                if (!row) return;
                row.querySelector('.row-price').value = parseFloat(
                    oldItems[pid].unit_price || oldItems[pid].price || 0,
                ).toFixed(2);
                row.querySelector('.row-qty').value = parseInt(oldItems[pid].quantity || 1);
                clampQty(row);
                calculateRowSubtotal(row);
            });

            updateSummary();

            @if (session('stock_shortage'))
                @php $short = session('stock_shortage'); @endphp
                showStockAlert(@json($short['product_id']), @json($short['product']), @json($short['wanted']));
            @endif
        });
    </script>
@endsection
