@extends('layouts.app')
@section('title', 'Edit Warehouse - Store Manager')
@section('content')
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h3 class="fw-bold text-dark">Edit Warehouse</h3>
        <a href="{{ route('warehouses.index') }}" class="btn btn-outline-secondary">
            <i class="fa-solid fa-arrow-left me-1"></i> Back to Warehouses
        </a>
    </div>

    <div class="row">
        <div class="col-md-12">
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

        @if(session('error'))
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <i class="fa-solid fa-circle-xmark me-2"></i>
                <strong>Could not save:</strong> {{ session('error') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        @endif --}}

            <div class="card border-0 p-4 shadow-sm">
                <form action="{{ route('warehouses.update', $warehouse->id) }}" method="POST">
                    @csrf
                    @method('PUT')
                    <div class="row g-2 d-flex">
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-bold">Branch <span class="text-danger">*</span></label>
                            <select class="form-select js-example-basic-single" name="branch_id" required>
                                <option value="">-- Select Branch --</option>
                                @foreach ($branches as $branch)
                                    <option
                                        value="{{ $branch->id }}"
                                        {{ old('branch_id', $warehouse->branch_id) == $branch->id ? 'selected' : '' }}
                                    >
                                        {{ $branch->name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-bold">Warehouse Name <span class="text-danger">*</span></label>
                            <input
                                type="text"
                                name="name"
                                class="form-control"
                                placeholder="e.g. Main Warehouse"
                                value="{{ old('name', $warehouse->name) }}"
                                required
                            />
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-bold">Address</label>
                            <input
                                type="text"
                                name="address"
                                class="form-control"
                                placeholder="e.g. 123 Main St"
                                value="{{ old('address', $warehouse->address) }}"
                            />
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-bold">Phone</label>
                            <input
                                type="text"
                                name="phone"
                                class="form-control"
                                placeholder="e.g. 011112222"
                                value="{{ old('phone', $warehouse->phone) }}"
                            />
                        </div>
                    </div>
                    <div class="d-flex gap-2">
                        <button type="submit" class="btn btn-primary px-4">
                            <i class="fa-solid fa-floppy-disk me-1"></i> Save Warehouse
                        </button>
                        <a href="{{ route('warehouses.index') }}" class="btn btn-outline-danger px-4">Cancel</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection
