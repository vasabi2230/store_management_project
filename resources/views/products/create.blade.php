@extends('layouts.app')

<style>
    .image-upload-wrapper {
        position: relative;
        border: 2px dashed #cbd5e1;
        border-radius: 12px;
        padding: 30px 20px;
        background-color: #f8fafc;
        transition: all 0.3s ease;
        cursor: pointer;
        min-height: 160px;
        display: flex;
        align-items: center;
        justify-content: center;
    }

    .image-upload-wrapper:hover {
        border-color: #0d6efd;
        background-color: #f1f5f9;
    }

    .image-upload-wrapper input[type='file'] {
        position: absolute;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        opacity: 0;
        cursor: pointer;
        z-index: 2;
    }

    .image-preview-container {
        position: relative;
        z-index: 3;
    }

    .image-preview-container img {
        max-height: 140px;
        border-radius: 8px;
        object-fit: cover;
        box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1);
    }

    .btn-remove {
        position: absolute;
        top: -10px;
        right: -10px;
        background: #dc3545;
        color: white;
        border: none;
        border-radius: 50%;
        width: 26px;
        height: 26px;
        display: flex;
        align-items: center;
        justify-content: center;
        cursor: pointer;
        font-size: 14px;
    }

    .select2-container--default .select2-selection--single {
        height: calc(1.5em + 0.75rem + 2px);
        padding: 0.375rem 0.75rem;
        border: 1px solid #dee2e6;
        border-radius: 0.375rem;
        display: flex;
        align-items: center;
    }

    .select2-container--default .select2-selection--single .select2-selection__arrow {
        height: 100%;
    }
</style>

@section('title', 'Add Product - Store Manager')

@section('content')
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h3 class="fw-bold text-dark">Add New Product</h3>
        <a href="{{ route('products.index') }}" class="btn btn-outline-secondary">
            <i class="fa-solid fa-arrow-left me-1"></i> Back to Products
        </a>
    </div>

    <div class="card p-4">
        @if ($errors->any())
            <div class="alert alert-danger">
                <ul class="mb-0">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form action="{{ route('products.store') }}" method="POST" enctype="multipart/form-data">
            @csrf

            <div class="row g-3">
                <div class="col-md-6">
                    <label for="code" class="form-label fw-semibold">Product Code / Barcode <span
                            class="text-danger">*</span></label>
                    <input type="text" class="form-control" id="code" name="code" value="{{ old('code') }}"
                        placeholder="e.g. PRD-1001" required />
                </div>

                <div class="col-md-6">
                    <label for="name" class="form-label fw-semibold">Product Name <span
                            class="text-danger">*</span></label>
                    <input type="text" class="form-control" id="name" name="name" value="{{ old('name') }}"
                        placeholder="e.g. MacBook Pro 16 Inch" required />
                </div>

                <div class="col-md-6">
                    <label for="category_id" class="form-label fw-semibold">Category <span
                            class="text-danger">*</span></label>
                    <select class="form-select js-example-basic-single" id="category_id" name="category_id" required>
                        <option value="">-- Select Category --</option>
                        @foreach ($categories as $category)
                            <option value="{{ $category->id }}" @selected(old('category_id') == $category->id)>{{ $category->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="col-md-6">
                    <label for="unit_id" class="form-label fw-semibold">Unit of Measure <span
                            class="text-danger">*</span></label>
                    <select class="form-select js-example-basic-single" id="unit_id" name="unit_id" required>
                        <option value="">-- Select Unit --</option>
                        @foreach ($units as $unit)
                            <option value="{{ $unit->id }}" @selected(old('unit_id') == $unit->id)>{{ $unit->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="col-md-6">
                    <label for="branch_id" class="form-label fw-semibold">Branch <span class="text-danger">*</span></label>
                    <select class="form-select js-example-basic-single" id="branch_id" name="branch_id" required>
                        <option value="">-- Select Branch --</option>
                        @foreach ($branches as $branch)
                            <option value="{{ $branch->id }}" @selected(old('branch_id') == $branch->id)>{{ $branch->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="col-md-6">
                    <label for="warehouses_id" class="form-label fw-semibold">Warehouse <span
                            class="text-danger">*</span></label>
                    <select class="form-select js-example-basic-single" id="warehouses_id" name="warehouses_id" required>
                        <option value="">-- Select Warehouse --</option>
                        @foreach ($warehouses as $warehouse)
                            <option value="{{ $warehouse->id }}" data-branch-id="{{ $warehouse->branch_id }}"
                                @selected(old('warehouses_id') == $warehouse->id)>
                                {{ $warehouse->name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="col-md-6">
                    <label for="cost" class="form-label fw-semibold">Cost Price ($) <span
                            class="text-danger">*</span></label>
                    <div class="input-group">
                        <span class="input-group-text">$</span>
                        <input type="number" step="0.01" class="form-control" id="cost" name="cost"
                            value="{{ old('cost', '0.00') }}" placeholder="0.00" required />
                    </div>
                </div>

                <div class="col-md-6">
                    <label for="price" class="form-label fw-semibold">Selling Price ($) <span
                            class="text-danger">*</span></label>
                    <div class="input-group">
                        <span class="input-group-text">$</span>
                        <input type="number" step="0.01" class="form-control" id="price" name="price"
                            value="{{ old('price', '0.00') }}" placeholder="0.00" required />
                    </div>
                </div>

                <div class="col-md-12">
                    <label for="image" class="form-label fw-semibold">Product Image</label>
                    <div class="image-upload-wrapper">
                        <input type="file" class="form-control" id="image" name="image" accept="image/*"
                            onchange="previewImage(event)" />
                        <div class="upload-content text-center" id="uploadContent">
                            <i class="fa-solid fa-cloud-arrow-up fs-2 text-primary mb-2"></i>
                            <h6 class="fw-bold mb-1">Click to upload or drag & drop</h6>
                            <p class="text-muted small mb-0">PNG, JPG, WEBP or GIF (Max: 2MB)</p>
                        </div>
                        <div class="image-preview-container d-none" id="previewContainer">
                            <img id="imagePreview" src="#" alt="Image Preview" />
                            <button type="button" class="btn-remove" style="z-index: 999" onclick="removeImage()">
                                <i class="fa-solid fa-xmark"></i>
                            </button>
                        </div>
                    </div>
                </div>

                <div class="col-md-12">
                    <label for="description" class="form-label fw-semibold">Description <span
                            class="text-danger">*</span></label>
                    <textarea name="description" id="description" class="form-control" style="height: 100px">{{ old('description') }}</textarea>
                </div>
            </div>

            <hr class="my-4" />

            <div class="d-flex gap-2">
                <button type="submit" class="btn btn-primary">
                    <i class="fa-solid fa-check me-1"></i> Save Product
                </button>
                <a href="{{ route('products.index') }}" class="btn btn-light border">Cancel</a>
            </div>
        </form>
    </div>

    @php
        $warehousesPayload = [];
        foreach ($warehouses as $w) {
            $warehousesPayload[] = [
                'id' => $w->id,
                'name' => $w->name,
                'branch_id' => $w->branch_id,
            ];
        }
    @endphp

    <script>
        (function() {
            const warehousesData = @json($warehousesPayload);
            const oldBranchId = @json((string) old('branch_id', ''));
            const oldWarehouseId = @json((string) old('warehouses_id', ''));

            function initWarehouseFilter() {
                const $branch = window.jQuery ? jQuery('#branch_id') : null;
                const $warehouse = window.jQuery ? jQuery('#warehouses_id') : null;
                const branchEl = document.getElementById('branch_id');
                const warehouseEl = document.getElementById('warehouses_id');

                if (!branchEl || !warehouseEl) return;

                function renderWarehouses(branchId, selectedId = '') {
                    const bId = String(branchId || '');
                    const filtered = bId ?
                        warehousesData.filter(w => String(w.branch_id) === bId) :
                        warehousesData;

                    // Keep existing Select2 instance/theme; just rebuild options
                    if ($warehouse && $warehouse.hasClass('select2-hidden-accessible')) {
                        $warehouse.empty();
                        $warehouse.append(new Option('-- Select Warehouse --', '', false, false));

                        filtered.forEach(w => {
                            const isSelected = String(w.id) === String(selectedId);
                            const option = new Option(w.name, w.id, isSelected, isSelected);
                            $warehouse.append(option);
                        });

                        $warehouse.val(selectedId && filtered.some(w => String(w.id) === String(selectedId)) ?
                            selectedId : '');
                        $warehouse.trigger('change.select2');
                    } else {
                        warehouseEl.innerHTML = '<option value="">-- Select Warehouse --</option>';
                        filtered.forEach(w => {
                            const opt = document.createElement('option');
                            opt.value = w.id;
                            opt.textContent = w.name;
                            if (String(w.id) === String(selectedId)) {
                                opt.selected = true;
                            }
                            warehouseEl.appendChild(opt);
                        });
                    }
                }

                if (oldBranchId) {
                    branchEl.value = oldBranchId;
                    if ($branch && $branch.hasClass('select2-hidden-accessible')) {
                        $branch.trigger('change.select2');
                    }
                }
                renderWarehouses(branchEl.value, oldWarehouseId);

                branchEl.addEventListener('change', function() {
                    renderWarehouses(this.value, '');
                });

                if ($branch && window.jQuery) {
                    $branch.on('select2:select select2:clear change', function() {
                        renderWarehouses(branchEl.value, '');
                    });
                }
            }

            if (document.readyState === 'loading') {
                document.addEventListener('DOMContentLoaded', () => setTimeout(initWarehouseFilter, 100));
            } else {
                setTimeout(initWarehouseFilter, 100);
            }
        })();

        function previewImage(event) {
            const input = event.target;
            const uploadContent = document.getElementById('uploadContent');
            const previewContainer = document.getElementById('previewContainer');
            const previewImage = document.getElementById('imagePreview');

            if (input.files && input.files[0]) {
                const reader = new FileReader();
                reader.onload = function(e) {
                    previewImage.src = e.target.result;
                    uploadContent.classList.add('d-none');
                    previewContainer.classList.remove('d-none');
                };
                reader.readAsDataURL(input.files[0]);
            }
        }

        function removeImage() {
            const input = document.getElementById('image');
            const uploadContent = document.getElementById('uploadContent');
            const previewContainer = document.getElementById('previewContainer');
            const previewImage = document.getElementById('imagePreview');

            if (input) {
                input.value = '';
            }
            previewImage.src = '#';
            previewContainer.classList.add('d-none');
            uploadContent.classList.remove('d-none');
        }
    </script>
@endsection
