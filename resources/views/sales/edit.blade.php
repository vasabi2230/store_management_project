@extends('layouts.app')

@section('title', 'Edit Sale - Store Manager')

@section('content')
    @php
        // Values saved in this sale. The controller's update() keeps discount / shipping / paid as they are.
        $savedPercent = (float) old('discount_percent', $sale->discount_percent ?? 0);
        $savedDollar = (float) old('discount_dollar', $sale->discount_dollar ?? 0);
        $savedShipping = (float) old('shipping', $sale->shipping ?? 0);
        $savedPaid = (float) old('paid_amount', $sale->getRawOriginal('paid') ?? 0);

        // Rows for the table: after a failed submit use old input, otherwise the saved items
        $initialItems = old('items');
        if (! $initialItems) {
            $initialItems = [];
            foreach ($sale->items as $it) {
                $initialItems[$it->product_id] = [
                    'unit_price' => $it->unit_price,
                    'quantity' => $it->quantity,
                ];
            }
        }
    @endphp

    <div class="d-flex justify-content-between align-items-center mb-4">
        <h3 class="fw-bold text-dark">Edit Sale <span class="text-primary">{{ $sale->reference_no }}</span></h3>
        <a href="{{ route('sales.index') }}" class="btn btn-outline-secondary">
            <i class="fa-solid fa-arrow-left me-1"></i> Back to Sales
        </a>
    </div>

    <div class="row">
        <div class="col-md-12">
            <!-- Validation Error Display -->
            @if ($errors->any())
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <i class="fa-solid fa-triangle-exclamation me-2"></i>
                    <strong>Validation Errors:</strong>
                    <ul class="mt-1 mb-0 ps-3">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            @endif

            <!-- Server / Database Error Display -->
            @if (session('error'))
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <i class="fa-solid fa-circle-xmark me-2"></i>
                    <strong>Could not save:</strong> {{ session('error') }}
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            @endif

            <div class="card border-0 p-4 shadow-sm" style="overflow: visible !important">
                <form action="{{ route('sales.update', $sale->id) }}" method="POST" id="saleForm">
                    @csrf
                    @method('PUT')

                    <div class="row g-3 mb-3">
                        <div class="col-md-4">
                            <label class="form-label fw-bold">Reference No</label>
                            {{-- display only: the controller does not change the reference on update --}}
                            <input type="text" class="form-control" value="{{ $sale->reference_no }}" disabled />
                        </div>
                    </div>

                    <!-- Branch, Customer & Date Row -->
                    <div class="row g-3 mb-4">
                        <div class="col-md-4">
                            <label class="form-label fw-bold">Branch <span class="text-danger">*</span></label>
                            <select class="js-example-basic-single form-select" name="branch_id" required>
                                <option value="">-- Select Branch --</option>
                                @foreach ($branches ?? [] as $branch)
                                    <option
                                        value="{{ $branch->id }}"
                                        {{ old('branch_id', $sale->branch_id) == $branch->id ? 'selected' : '' }}
                                    >
                                        {{ $branch->name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-bold">Customer <span class="text-danger">*</span></label>
                            <select class="js-example-basic-single form-select" name="customer_id" required>
                                <option value="">-- Select Customer --</option>
                                @foreach ($customers ?? [] as $customer)
                                    <option
                                        value="{{ $customer->id }}"
                                        {{ old('customer_id', $sale->customer_id) == $customer->id ? 'selected' : '' }}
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
                                value="{{ old('date', \Carbon\Carbon::parse($sale->date)->format('Y-m-d\TH:i')) }}"
                                required
                            />
                        </div>
                    </div>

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
                            @foreach ($products ?? [] as $product)
                                @php $catName = $product->category->name ?? 'N/A'; @endphp
                                <div
                                    class="search-item border-bottom d-flex justify-content-between align-items-center p-3"
                                    style="cursor: pointer"
                                    data-id="{{ $product->id }}"
                                    data-name="{{ $product->name }}"
                                    data-code="{{ $product->code }}"
                                    data-price="{{ $product->price }}"
                                    data-qty="{{ $product->quantity }}"
                                >
                                    <div>
                                        <strong class="text-primary">[{{ $product->code }}]</strong>
                                        <span class="fw-bold text-dark me-2">{{ $product->name }}</span>
                                        <small class="text-muted">({{ $catName }})</small>
                                    </div>
                                    <div>
                                        <span class="badge bg-secondary">Stock: {{ $product->quantity }}</span>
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
                                <!-- Existing rows are added here by JavaScript -->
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

                    <!-- 3. Saved discount / shipping / paid (read only) + live summary -->
                    <div class="row g-3 mt-1 mb-4">
                        <div class="col-md-6">
                            <div class="alert alert-secondary small py-2">
                                <i class="fa-solid fa-circle-info me-1"></i>
                                Discount, shipping and paid amount are kept from the original sale. Click
                                <strong>Edit More</strong> to change them.
                            </div>
                            <ul class="list-group">
                                <li class="list-group-item d-flex justify-content-between">
                                    <span class="text-muted">Discount</span>
                                    <span id="saved_discount_display">
                                        @if ($savedPercent > 0)
                                            {{ $savedPercent }}%
                                        @elseif ($savedDollar > 0)
                                            ${{ number_format($savedDollar, 2) }}
                                        @else
                                            N/A
                                        @endif
                                    </span>
                                </li>
                                <li class="list-group-item d-flex justify-content-between">
                                    <span class="text-muted">Shipping</span>
                                    <span id="saved_shipping_display">${{ number_format($savedShipping, 2) }}</span>
                                </li>
                                <li class="list-group-item d-flex justify-content-between">
                                    <span class="text-muted">Paid</span>
                                    <span id="saved_paid_display" class="text-success fw-bold"
                                        >${{ number_format($savedPaid, 2) }}</span>
                                </li>
                            </ul>
                            <div class="edit_more mt-2 text-end">
                                <button type="button" class="btn btn-outline-primary btn-sm" id="btn_edit_more">
                                    <i class="fa-solid fa-pen-to-square me-1"></i> Edit More
                                </button>
                            </div>

                            {{-- these 4 values are sent to the controller; the Edit More popup changes them --}}
                            <input
                                type="hidden"
                                name="discount_percent"
                                id="hid_discount_percent"
                                value="{{ $savedPercent }}"
                            />
                            <input
                                type="hidden"
                                name="discount_dollar"
                                id="hid_discount_dollar"
                                value="{{ $savedDollar }}"
                            />
                            <input type="hidden" name="shipping" id="hid_shipping" value="{{ $savedShipping }}" />
                            <input type="hidden" name="paid_amount" id="hid_paid_amount" value="{{ $savedPaid }}" />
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

                    <!-- shows up when the new total makes the saved discount / paid invalid -->
                    <div id="summary_warning" class="alert alert-danger d-none py-2" role="alert">
                        <i class="fa-solid fa-triangle-exclamation me-2"></i>
                        <span id="summary_warning_text"></span>
                    </div>

                    <div class="d-flex gap-2">
                        <button type="submit" class="btn btn-primary px-4">
                            <i class="fa-solid fa-floppy-disk me-1"></i> Update Sale
                        </button>
                        <a href="{{ route('sales.index') }}" class="btn btn-outline-danger px-4">Cancel</a>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Edit More Modal (paid / discount / shipping) -->
    <div class="modal fade" id="editMoreModal" tabindex="-1" aria-labelledby="editMoreLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title fw-bold" id="editMoreLabel">Edit Paid, Discount &amp; Shipping</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div id="more_error" class="alert alert-danger d-none py-2" role="alert"></div>
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label for="more_paid" class="form-label fw-bold">Paid Amount ($)</label>
                            <input type="number" step="0.01" min="0" id="more_paid" class="form-control" />
                        </div>
                        <div class="col-md-6">
                            <label for="more_shipping" class="form-label fw-bold">Shipping ($)</label>
                            <input type="number" step="0.01" min="0" id="more_shipping" class="form-control" />
                        </div>
                        <div class="col-md-6">
                            <label for="more_percent" class="form-label fw-bold">Discount (%)</label>
                            <select id="more_percent" class="form-select">
                                <option value="0">-- No discount --</option>
                                @foreach ([10, 20, 30, 40, 50, 60, 70, 80, 90, 100] as $percent)
                                    <option value="{{ $percent }}">{{ $percent }}%</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label for="more_dollar" class="form-label fw-bold">Discount ($)</label>
                            <input type="number" step="0.01" min="0" id="more_dollar" class="form-control" />
                        </div>
                    </div>
                    <div class="form-text mt-2">Use only one discount: percent <strong>or</strong> dollar.</div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                    <button type="button" class="btn btn-primary" id="save_more_changes">Save changes</button>
                </div>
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

            // Summary elements
            const sumTotal = document.getElementById('sum_total');
            const sumDiscount = document.getElementById('sum_discount');
            const sumShipping = document.getElementById('sum_shipping');
            const sumGrand = document.getElementById('sum_grand');
            const sumBalance = document.getElementById('sum_balance');
            const statusBadge = document.getElementById('payment_status_badge');
            const summaryWarning = document.getElementById('summary_warning');
            const warningText = document.getElementById('summary_warning_text');

            // Values saved in the sale (kept by the controller on update)
            const saved = {
                percent: {{ $savedPercent }},
                dollar: {{ $savedDollar }},
                shipping: {{ $savedShipping }},
                paid: {{ $savedPaid }},
            };

            // Modal elements
            const editModalEl = document.getElementById('editModal');
            const editModal = new bootstrap.Modal(editModalEl);
            const editRowIdInput = document.getElementById('edit_row_id');
            const editQtyInput = document.getElementById('edit_qty');
            const editPriceInput = document.getElementById('edit_price');
            const saveModalBtn = document.getElementById('save_modal_changes');

            const fmt = (n) => (Math.round(n * 100) / 100).toFixed(2);

            function toggleSearchState() {
                const branchSelected = branchSelect && branchSelect.value.trim() !== '';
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

            // 1. Live Search Logic
            input.addEventListener('input', function () {
                const text = this.value.toLowerCase().trim();
                let matches = 0;

                if (text.length > 0) {
                    searchItems.forEach((item) => {
                        const code = String(item.dataset.code || '').toLowerCase();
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
                    const name = this.dataset.name;
                    const price = parseFloat(this.dataset.price) || 0;

                    input.value = '';
                    results.style.display = 'none';

                    const existingRow = document.getElementById(`row_item_${id}`);
                    if (existingRow) {
                        const qtyInput = existingRow.querySelector('.row-qty');
                        qtyInput.value = parseInt(qtyInput.value || 0) + 1;
                        calculateRowSubtotal(existingRow);
                        return;
                    }

                    const tr = document.createElement('tr');
                    tr.className = 'sale-row';
                    tr.id = `row_item_${id}`;

                    tr.innerHTML = `
                        <td class="row-number text-center align-middle fw-bold text-muted"></td>
                        <td class="align-middle">
                            <strong>[${code}]</strong> ${name}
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
                            <input type="number" name="items[${id}][quantity]" class="form-control text-center row-qty" value="1" min="1" required>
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
                    calculateRowSubtotal(e.target.closest('tr'));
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
                    editPriceInput.value = row.querySelector('.row-price').value;

                    editModal.show();
                }
            });

            // 4. Save Modal Changes
            saveModalBtn.addEventListener('click', function () {
                const targetRow = document.getElementById(editRowIdInput.value);

                if (targetRow) {
                    const newQty = parseInt(editQtyInput.value) || 1;
                    const newPrice = parseFloat(editPriceInput.value) || 0;

                    targetRow.querySelector('.row-qty').value = newQty;
                    targetRow.querySelector('.row-price').value = newPrice.toFixed(2);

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

            function calculateRowSubtotal(row) {
                const qty = parseFloat(row.querySelector('.row-qty').value) || 0;
                const price = parseFloat(row.querySelector('.row-price').value) || 0;
                const subtotal = qty * price;

                row.querySelector('.row-subtotal').textContent = subtotal.toFixed(2);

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

            // Same rules as SaleController::calculateTotals()
            let summaryInvalid = false;

            function updateSummary() {
                const total = parseFloat(totalDisplay.textContent) || 0;

                const discount = saved.percent > 0 ? Math.round(total * saved.percent) / 100 : saved.dollar;

                const grand = total - discount + saved.shipping;
                const balance = grand - saved.paid;

                sumTotal.textContent = fmt(total);
                sumDiscount.textContent = '- ' + fmt(discount);
                sumShipping.textContent = '+ ' + fmt(saved.shipping);
                sumGrand.textContent = fmt(grand);
                sumBalance.textContent = fmt(balance);

                // problems that the server would reject
                let msg = '';
                if (discount > total + 0.005) {
                    msg = 'The saved discount ($' + fmt(discount) + ') is more than the new total ($' + fmt(total) + ').';
                } else if (saved.paid > grand + 0.005) {
                    msg =
                        'The saved paid amount ($' +
                        fmt(saved.paid) +
                        ') is more than the new grand total ($' +
                        fmt(grand) +
                        ').';
                }
                summaryInvalid = msg !== '';
                summaryWarning.classList.toggle('d-none', !summaryInvalid);
                warningText.textContent = msg;

                // payment status: pending = nothing paid, partial = some, paid = all
                let label = 'Pending',
                    cls = 'bg-danger';
                if (total > 0 && saved.paid > 0) {
                    if (saved.paid >= grand - 0.005) {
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

            // 6. Edit More popup: paid / discount / shipping
            const moreModal = new bootstrap.Modal(document.getElementById('editMoreModal'));
            const morePaid = document.getElementById('more_paid');
            const moreShipping = document.getElementById('more_shipping');
            const morePercent = document.getElementById('more_percent');
            const moreDollar = document.getElementById('more_dollar');
            const moreError = document.getElementById('more_error');

            function renderSaved() {
                const disp = document.getElementById('saved_discount_display');
                if (saved.percent > 0) disp.textContent = saved.percent + '%';
                else if (saved.dollar > 0) disp.textContent = '$' + fmt(saved.dollar);
                else disp.textContent = 'N/A';

                document.getElementById('saved_shipping_display').textContent = '$' + fmt(saved.shipping);
                document.getElementById('saved_paid_display').textContent = '$' + fmt(saved.paid);

                document.getElementById('hid_discount_percent').value = saved.percent;
                document.getElementById('hid_discount_dollar').value = saved.dollar;
                document.getElementById('hid_shipping').value = saved.shipping;
                document.getElementById('hid_paid_amount').value = saved.paid;
            }

            document.getElementById('btn_edit_more').addEventListener('click', function () {
                morePaid.value = saved.paid;
                moreShipping.value = saved.shipping;
                moreDollar.value = saved.dollar;

                // a saved percent that is not in the list (for example 15) is added so it is not lost
                if (!Array.from(morePercent.options).some((o) => parseFloat(o.value) === saved.percent)) {
                    morePercent.add(new Option(saved.percent + '%', saved.percent));
                }
                morePercent.value = saved.percent;

                moreError.classList.add('d-none');
                moreModal.show();
            });

            document.getElementById('save_more_changes').addEventListener('click', function () {
                const paid = parseFloat(morePaid.value) || 0;
                const shipping = parseFloat(moreShipping.value) || 0;
                const percent = parseFloat(morePercent.value) || 0;
                const dollar = parseFloat(moreDollar.value) || 0;

                let msg = '';
                if (paid < 0 || shipping < 0 || dollar < 0) msg = 'Values cannot be negative.';
                else if (percent > 0 && dollar > 0)
                    msg = 'You can use only one discount: choose Discount (%) or Discount ($), not both.';

                if (msg) {
                    moreError.textContent = msg;
                    moreError.classList.remove('d-none');
                    return;
                }

                saved.paid = paid;
                saved.shipping = shipping;
                saved.percent = percent;
                saved.dollar = dollar;

                renderSaved();
                updateSummary(); // shows the red warning if the new values do not fit the total
                moreModal.hide();
            });

            // 7. Block submit: empty table, or the saved discount / paid no longer fit
            document.getElementById('saleForm').addEventListener('submit', function (e) {
                if (entriesBody.querySelectorAll('tr').length === 0) {
                    e.preventDefault();
                    alert('Please add at least one product before saving.');
                    return;
                }

                if (summaryInvalid) {
                    e.preventDefault();
                    alert(warningText.textContent);
                }
            });

            // 8. Load the rows of this sale (or the old input after a failed submit)
            const initialItems = @json($initialItems);
            Object.keys(initialItems).forEach(function (pid) {
                const src = document.querySelector('.search-item[data-id="' + pid + '"]');
                if (!src) return;
                src.click();
                const row = document.getElementById('row_item_' + pid);
                if (!row) return;
                row.querySelector('.row-price').value = parseFloat(
                    initialItems[pid].unit_price || initialItems[pid].price || 0,
                ).toFixed(2);
                row.querySelector('.row-qty').value = parseInt(initialItems[pid].quantity || 1);
                calculateRowSubtotal(row);
            });

            updateSummary();
        });
    </script>
@endsection
