@extends('layouts.app')

@section('title', 'Suppliers - Store Manager')

@section('content')
    <div class="card mb-3 border-0 shadow-sm">
        <div class="card-header d-flex align-items-center justify-content-between bg-white">
            <h3 class="fw-bold text-dark">Supplier Management</h3>
            <a href="{{ route('suppliers.create') }}" class="btn btn-primary">
                <i class="fa-solid fa-plus me-1"></i> Add Supplier
            </a>
        </div>
    </div>

    {{-- @if (session('success'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <i class="fa-solid fa-circle-check me-2"></i>{{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    @if (session('error'))
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <i class="fa-solid fa-triangle-exclamation me-2"></i>{{ session('error') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    @if ($errors->any())
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <ul class="mb-0 ps-3">
                @foreach ($errors->all() as $error)
                    <li><i class="fa-solid fa-exclamation me-1"></i> {{ $error }}</li>
                @endforeach
            </ul>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif --}}

    <div class="row g-3 mb-4">
        <div class="col-lg-3 col-6">
            <div class="card h-100 border-0 shadow-sm">
                <div class="card-body d-flex align-items-center gap-3">
                    <div
                        class="rounded-3 bg-info bg-opacity-10 text-info d-flex align-items-center justify-content-center"
                        style="width: 48px; height: 48px"
                    >
                        <i class="fa-solid fa-users fs-5"></i>
                    </div>
                    <div>
                        <div class="text-muted small">Total Suppliers</div>
                        <div class="fs-4 fw-bold text-dark">{{ number_format($stats['total_suppliers']) }}</div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- ONE card: search bar on top, table below --}}
    <div class="card border-0 shadow-sm">
        <div class="card-body border-bottom py-3">
            <div class="row align-items-center justify-content-between g-2">
                <!-- Show Per Page Dropdown -->
                <div class="d-flex align-items-center col-auto gap-2">
                    <label for="perPageSelect" class="fw-semibold text-secondary small mb-0">Show</label>
                    <select
                        id="perPageSelect"
                        class="form-select form-select-sm"
                        style="width: 80px"
                        onchange="changePerPage(this.value)"
                    >
                        <option value="10" {{ request('per_page') == '10' ? 'selected' : '' }}>10</option>
                        <option value="25" {{ request('per_page', '25') == '25' ? 'selected' : '' }}>25</option>
                        <option value="50" {{ request('per_page') == '50' ? 'selected' : '' }}>50</option>
                        <option value="100" {{ request('per_page') == '100' ? 'selected' : '' }}>100</option>
                        <option value="all" {{ request('per_page') == 'all' ? 'selected' : '' }}>All</option>
                    </select>
                </div>

                <!-- Automatic Search Form -->
                <div class="col-md-4">
                    <form id="autoSearchForm" action="{{ route('suppliers.index') }}" method="GET" class="m-0">
                        <input type="hidden" name="per_page" value="{{ request('per_page', 25) }}" />
                        <div class="input-group">
                            <span class="input-group-text border-end-0 bg-white">
                                <i class="fa-solid fa-magnifying-glass text-muted"></i>
                            </span>
                            <input
                                type="text"
                                name="search"
                                id="liveSearchInput"
                                class="form-control border-start-0 ps-0"
                                placeholder="Search name, phone, email, address..."
                                value="{{ request('search') }}"
                                autocomplete="off"
                            />
                        </div>
                    </form>
                </div>
            </div>
        </div>

        {{-- listWrap = the part that the live search refreshes (the search box is OUTSIDE of it) --}}
        <div id="listWrap">
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table-hover mb-0 table align-middle">
                        <thead class="table-light">
                            <tr>
                                <th class="ps-4">ID</th>
                                <th>Name</th>
                                <th>Phone</th>
                                <th>Email</th>
                                <th>Address</th>
                                <th class="pe-4 text-end">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($suppliers as $supplier)
                                <tr>
                                    <td class="font-monospace ps-4">{{ $supplier->id }}</td>
                                    <td class="fw-semibold">{{ $supplier->name }}</td>
                                    <td>{{ $supplier->phone ?? 'N/A' }}</td>
                                    <td>{{ $supplier->email ?? 'N/A' }}</td>
                                    <td>{{ $supplier->address ?? 'N/A' }}</td>
                                    <td class="pe-4 text-end">
                                        <button
                                            type="button"
                                            class="edit-supplier-btn btn btn-sm btn-outline-secondary me-1"
                                            data-id="{{ $supplier->id }}"
                                            data-name="{{ $supplier->name }}"
                                            data-phone="{{ $supplier->phone ?? '' }}"
                                            data-email="{{ $supplier->email ?? '' }}"
                                            data-address="{{ $supplier->address ?? '' }}"
                                        >
                                            <i class="fa-solid fa-pen"></i>
                                        </button>
                                        <button
                                            type="button"
                                            class="btn btn-sm btn-outline-danger"
                                            onclick="confirmDelete({{ $supplier->id }}, '{{ addslashes($supplier->name) }}')"
                                        >
                                            <i class="fa-solid fa-trash"></i>
                                        </button>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="text-muted py-4 text-center">No suppliers found.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            {{-- Pagination links (your old page did not have these, so you could only ever see page 1) --}}
            @if ($suppliers->hasPages())
                <div class="card-footer border-top-0 bg-white py-3">
                    <div class="d-flex justify-content-between align-items-center">
                        <div class="small text-muted">
                            Showing {{ $suppliers->firstItem() }} to {{ $suppliers->lastItem() }} of {{ $suppliers->total() }} results
                        </div>
                        <div>{{ $suppliers->appends(request()->query())->links('pagination::bootstrap-4') }}</div>
                    </div>
                </div>
            @endif
        </div>
        {{-- end of listWrap --}}
    </div>
    {{-- end of card --}}

    <!-- Edit Supplier Modal -->
    <div class="modal fade" id="editSupplierModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg">
            <div class="modal-content rounded-4 border-0 shadow">
                <div class="modal-header border-bottom-0 pb-0">
                    <h5 class="modal-title fw-bold text-dark">Edit Supplier</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form id="editSupplierForm" action="" method="POST">
                    @csrf
                    @method('PUT')
                    <div class="modal-body p-4">
                        <!-- Current vs New Name Comparison -->
                        <div class="d-flex align-items-center mb-3">
                            <div style="width: 45%">
                                <label class="form-label fw-semibold">Current Name</label>
                                <input type="text" id="modalOriginalName" class="form-control bg-light" readonly />
                            </div>
                            <div class="mt-4 text-center" style="width: 10%">
                                <i class="fa-solid fa-arrow-right-long fs-4 text-muted"></i>
                            </div>
                            <div style="width: 45%">
                                <label for="modalNewName" class="form-label fw-semibold"
                                    >New Name <span class="text-danger">*</span></label>
                                <input
                                    type="text"
                                    class="form-control"
                                    id="modalNewName"
                                    name="name"
                                    placeholder="Enter new supplier name..."
                                    required
                                />
                            </div>
                        </div>

                        <div class="row g-3 mb-3">
                            <div class="col-md-6">
                                <label for="modalPhone" class="form-label fw-semibold">Phone</label>
                                <input
                                    type="text"
                                    class="form-control"
                                    id="modalPhone"
                                    name="phone"
                                    placeholder="Enter phone number..."
                                />
                            </div>
                            <div class="col-md-6">
                                <label for="modalEmail" class="form-label fw-semibold">Email</label>
                                <input
                                    type="email"
                                    class="form-control"
                                    id="modalEmail"
                                    name="email"
                                    placeholder="Enter email address..."
                                />
                            </div>
                        </div>

                        <div>
                            <label for="modalAddress" class="form-label fw-semibold">Address</label>
                            <textarea
                                class="form-control"
                                id="modalAddress"
                                name="address"
                                rows="3"
                                placeholder="Enter supplier address..."
                            ></textarea>
                        </div>
                    </div>

                    <div class="modal-footer border-top-0 pt-0">
                        <button type="button" class="btn btn-light rounded-3 px-4" data-bs-dismiss="modal">
                            Cancel
                        </button>
                        <button type="submit" class="btn btn-primary rounded-3 fw-bold px-4">
                            <i class="fa-solid fa-save me-1"></i> Save Changes
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Delete Confirmation Modal -->
    <div class="modal fade" id="deleteConfirmModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content rounded-4 border-0 shadow">
                <div class="modal-body p-4 text-center">
                    <i class="fa-solid fa-triangle-exclamation text-danger fs-1 mb-3"></i>
                    <h4 class="fw-bold text-dark">Are you sure?</h4>
                    <p class="text-muted mb-4">
                        You are about to delete supplier <strong id="deleteSupplierName" class="text-dark"></strong>.
                        This action cannot be undone.
                    </p>

                    <form id="deleteSupplierForm" action="" method="POST">
                        @csrf
                        @method('DELETE')
                        <div class="d-flex justify-content-center gap-2">
                            <button type="button" class="btn btn-light rounded-3 px-4" data-bs-dismiss="modal">
                                Cancel
                            </button>
                            <button type="submit" class="btn btn-danger rounded-3 fw-bold px-4">
                                <i class="fa-solid fa-trash me-1"></i> Delete
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const searchInput = document.getElementById('liveSearchInput');
            const searchForm = document.getElementById('autoSearchForm');
            const listWrap = document.getElementById('listWrap');
            let timer = null;

            /* =====================================================
       LIVE SEARCH (no page reload)
       ===================================================== */

            // Load a URL in the background and replace only the table
            function loadList(url) {
                fetch(url)
                    .then((response) => response.text())
                    .then((html) => {
                        const newPage = new DOMParser().parseFromString(html, 'text/html');
                        const newList = newPage.getElementById('listWrap');

                        // Safety: if the answer has no table (for example a server error), load the page normally
                        if (!newList) {
                            window.location.href = url;
                            return;
                        }

                        listWrap.innerHTML = newList.innerHTML;
                        history.replaceState({}, '', url);
                    });
            }

            // Build the URL with the new search text
            function searchNow() {
                const url = new URL(window.location.href);
                url.searchParams.set('search', searchInput.value.trim());
                url.searchParams.delete('page');
                loadList(url);
            }

            // Search when the user stops typing
            searchInput.addEventListener('input', function () {
                clearTimeout(timer);
                timer = setTimeout(searchNow, 300);
            });

            // Enter key: search without reloading
            searchForm.addEventListener('submit', function (e) {
                e.preventDefault();
                searchNow();
            });

            // Pagination links: load the next page without reloading
            listWrap.addEventListener('click', function (e) {
                const link = e.target.closest('.pagination a');
                if (!link) return;
                e.preventDefault();
                loadList(link.href);
            });

            /* =====================================================
       EDIT BUTTON
       Listens on the whole page (document), NOT on each button,
       so it keeps working after the live search replaces the table.
       ===================================================== */
            const editModal = new bootstrap.Modal(document.getElementById('editSupplierModal'));
            const editForm = document.getElementById('editSupplierForm');
            const originalNameInput = document.getElementById('modalOriginalName');
            const newNameInput = document.getElementById('modalNewName');
            const phoneInput = document.getElementById('modalPhone');
            const emailInput = document.getElementById('modalEmail');
            const addressInput = document.getElementById('modalAddress');

            document.addEventListener('click', function (e) {
                const button = e.target.closest('.edit-supplier-btn');
                if (!button) return;

                editForm.action = '/suppliers/' + button.dataset.id;
                originalNameInput.value = button.dataset.name;
                newNameInput.value = button.dataset.name;
                phoneInput.value = button.dataset.phone;
                emailInput.value = button.dataset.email;
                addressInput.value = button.dataset.address;

                editModal.show();
            });
        });

        /* Functions used by onclick="..." in the HTML: they MUST be outside DOMContentLoaded */
        function changePerPage(value) {
            const url = new URL(window.location.href);
            url.searchParams.set('per_page', value);
            url.searchParams.set('page', '1');
            window.location.href = url.toString();
        }

        function confirmDelete(id, name) {
            document.getElementById('deleteSupplierName').textContent = '"' + name + '"';
            document.getElementById('deleteSupplierForm').action = '/suppliers/' + id;
            new bootstrap.Modal(document.getElementById('deleteConfirmModal')).show();
        }
    </script>
@endsection
