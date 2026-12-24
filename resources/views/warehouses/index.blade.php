@extends('layouts.app')

@section('title', 'Warehouses - Store Manager')

@section('content')
    <!-- Container for JS Alerts -->
    <div id="jsAlertContainer"></div>
    {{-- 
@if(session('success'))
    <div class="alert alert-success alert-dismissible fade show" role="alert">
        <i class="fa-solid fa-circle-check me-2"></i>{{ session('success') }}
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
@endif

@if(session('error'))
    <div class="alert alert-danger alert-dismissible fade show" role="alert">
        <i class="fa-solid fa-triangle-exclamation me-2"></i>{{ session('error') }}
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
@endif --}}

    <div class="card mb-3 border-0 shadow-sm">
        <div class="card-header d-flex justify-content-between align-items-center ">
            <div>
                <h3 class="fw-bold text-dark mb-0">Warehouses</h3>
                <span class="text-muted small">You can download the table as excel & You can import data using excel file.</span>
            </div>

            <div class="d-flex align-items-center gap-3">
                <span class="fw-semibold text-dark fs-6 d-flex align-items-center">
                    <i class="fa-solid fa-filter me-2"></i>Filter Warehouses
                </span>
                <div class="dropdown">
                    <button
                        class="btn btn-outline-secondary dropdown-toggle btn-sm"
                        type="button"
                        data-bs-toggle="dropdown"
                    >
                        <i class="fa-solid fa-bolt me-1"></i> Actions
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end">
                        <li>
                            <a href="{{ route('warehouses.create') }}" class="dropdown-item"
                                ><i class="fa-solid fa-plus me-1"></i> Add Warehouse</a>
                        </li>
                        <li>
                            <button type="button" class="dropdown-item" onclick="exportSelectedWarehouses()">
                                <i class="fa-solid fa-file-arrow-down me-2"></i> Export Selected
                            </button>
                        </li>
                        <li>
                            <button
                                type="button"
                                class="dropdown-item"
                                data-bs-toggle="modal"
                                data-bs-target="#importExcelModal"
                            >
                                <i class="fa-solid fa-file-arrow-up me-2"></i> Import From Excel File
                            </button>
                        </li>
                    </ul>
                </div>
                <button
                    type="button"
                    class="btn btn-outline-secondary btn-sm menu-toggle"
                    data-bs-toggle="collapse"
                    data-bs-target="#filterPanel"
                >
                    <i class="fa-solid fa-sliders me-1"></i>
                    <i class="bi bi-chevron-down chevron"></i>
                </button>
            </div>
        </div>

        <div id="filterPanel" class="collapse {{ request()->filled('name') ? 'show' : '' }}">
            <div class="card-body">
                <form id="filterForm" action="{{ route('warehouses.index') }}" method="GET">
                    {{-- keep the live-search text and page size when you click Submit --}}
                    <input type="hidden" name="search" value="{{ request('search') }}" />
                    <input type="hidden" name="per_page" value="{{ request('per_page', 10) }}" />

                    <div class="row g-3 mb-3">
                        <div class="col-md-4">
                            <label class="label fw-semibold text-dark form-label">Name Warehouse</label>
                            <input
                                type="text"
                                name="name"
                                class="form-control"
                                value="{{ request('name') }}"
                                placeholder="Search by warehouse name"
                            />
                        </div>
                    </div>
                    <div>
                        <button type="submit" class="btn btn-primary rounded-3">
                            <i class="fa-solid fa-magnifying-glass me-2"></i> Submit
                        </button>
                        <a href="{{ route('warehouses.index') }}" class="btn btn-outline-secondary"
                            ><i class="fa-solid fa-rotate-left me-1"></i>Reset</a>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div class="row g-3 mb-3">
        <div class="col-lg-3 col-6">
            <div class="card h-100 border-0 shadow-sm">
                <div class="card-body d-flex align-items-center gap-3">
                    <div
                        class="rounded-3 bg-primary bg-opacity-10 text-primary d-flex align-items-center justify-content-center"
                        style="width: 48px; height: 48px"
                    >
                        <i class="fa-solid fa-warehouse fs-5"></i>
                    </div>
                    <div>
                        <div class="text-muted small">Total Warehouses</div>
                        <div class="fs-4 fw-bold text-dark">{{ number_format($stats['total_warehouses']) }}</div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-lg-3 col-6">
            <div class="card h-100 border-0 shadow-sm">
                <div class="card-body d-flex align-items-center gap-3">
                    <div
                        class="rounded-3 bg-info bg-opacity-10 text-info d-flex align-items-center justify-content-center"
                        style="width: 48px; height: 48px"
                    >
                        <i class="fa-solid fa-code-branch fs-5"></i>
                    </div>
                    <div>
                        <div class="text-muted small">Branches Covered</div>
                        <div class="fs-4 fw-bold text-dark">{{ number_format($stats['branches_covered']) }}</div>
                    </div>
                </div>
            </div>
        </div>
    </div>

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
                        <option value="10" {{ request('per_page', '10') == '10' ? 'selected' : '' }}>10</option>
                        <option value="25" {{ request('per_page') == '25' ? 'selected' : '' }}>25</option>
                        <option value="50" {{ request('per_page') == '50' ? 'selected' : '' }}>50</option>
                        <option value="100" {{ request('per_page') == '100' ? 'selected' : '' }}>100</option>
                        <option value="all" {{ request('per_page') == 'all' ? 'selected' : '' }}>All</option>
                    </select>
                </div>

                <!-- Automatic Search Form -->
                <div class="col-md-4">
                    <form id="autoSearchForm" action="{{ route('warehouses.index') }}" method="GET" class="m-0">
                        <input type="hidden" name="per_page" value="{{ request('per_page', 10) }}" />
                        <div class="input-group">
                            <span class="input-group-text border-end-0 bg-white">
                                <i class="fa-solid fa-magnifying-glass text-muted"></i>
                            </span>
                            <input
                                type="text"
                                name="search"
                                id="liveSearchInput"
                                class="form-control border-start-0 ps-0"
                                placeholder="Search warehouse or branch..."
                                value="{{ request('search') }}"
                                autocomplete="off"
                            />
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <!-- listWrap = the part that the live search refreshes (the search box is OUTSIDE of it) -->
        <div id="listWrap">
            <!-- BULK DELETE FORM -->
            <form id="bulkForm" action="{{ route('warehouses.bulkDelete') }}" method="POST">
                @csrf
                <div class="card-header d-flex align-items-center justify-content-between bg-white">
                    <h5 class="fw-bold text-secondary fs-6 mb-0 text-start">List Warehouses</h5>
                    <button
                        type="submit"
                        class="btn btn-danger btn-sm rounded-2 d-none"
                        id="bulkDeleteBtn"
                        onclick="return confirm('Are you sure you want to delete selected items?');"
                    >
                        <i class="fa-solid fa-trash me-1"></i> Delete Selected
                    </button>
                </div>

                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table-hover mb-0 table align-middle">
                            <thead class="table-light">
                                <tr>
                                    <th class="ps-3">
                                        <input class="form-check-input" type="checkbox" id="selectAll" />
                                    </th>
                                    <th>#</th>
                                    <th>Warehouse Name</th>
                                    <th>Branch</th>
                                    <th>Address</th>
                                    <th>Phone</th>
                                    <th class="text-center">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($warehouses as $warehouse)
                                    <tr>
                                        <td class="ps-3">
                                            <input
                                                class="form-check-input warehouse-checkbox"
                                                type="checkbox"
                                                name="selected_warehouses[]"
                                                value="{{ $warehouse->id }}"
                                            />
                                        </td>
                                        <td><span class="fw-semibold text-dark">#{{ $warehouse->id }}</span></td>
                                        <td class="fw-semibold text-dark">{{ $warehouse->name }}</td>
                                        <td>{{ $warehouse->branch->name ?? 'N/A' }}</td>
                                        <td>{{ $warehouse->address ?? 'N/A' }}</td>
                                        <td>{{ $warehouse->phone ?? 'N/A' }}</td>
                                        <td class="text-center">
                                            <div class="dropdown">
                                                <button
                                                    class="btn btn-sm btn-outline-secondary dropdown-toggle px-3"
                                                    type="button"
                                                    data-bs-toggle="dropdown"
                                                >
                                                    Action
                                                </button>
                                                <ul class="dropdown-menu dropdown-menu-end">
                                                    <li>
                                                        <a
                                                            class="dropdown-item"
                                                            href="{{ route('warehouses.edit', $warehouse->id) }}"
                                                        ><i class="fa-solid fa-pen me-2"></i> Edit</a>
                                                    </li>
                                                    <li>
                                                        <button
                                                            type="button"
                                                            class="dropdown-item text-danger"
                                                            onclick="confirmDelete({{ $warehouse->id }}, '{{ addslashes($warehouse->name) }}')"
                                                        >
                                                            <i class="fa-solid fa-trash me-2"></i> Delete
                                                        </button>
                                                    </li>
                                                </ul>
                                            </div>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="7" class="text-muted py-4 text-center">No warehouses found.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>

                @if (method_exists($warehouses, 'hasPages') && $warehouses->hasPages())
                    <div class="card-footer border-top-0 bg-white py-3">
                        <div class="d-flex justify-content-between align-items-center">
                            <div class="small text-muted">
                                Showing {{ $warehouses->firstItem() }} to {{ $warehouses->lastItem() }} of {{ $warehouses->total() }} results
                            </div>
                            <div>{{ $warehouses->appends(request()->query())->links('pagination::bootstrap-4') }}</div>
                        </div>
                    </div>
                @endif
            </form>
        </div>
        {{-- end of listWrap --}}
    </div>

    <!-- Single Delete Confirmation Modal -->
    <div class="modal fade" id="deleteConfirmModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content rounded-4 border-0 shadow">
                <div class="modal-body p-4 text-center">
                    <i class="fa-solid fa-triangle-exclamation text-danger fs-1 mb-3"></i>
                    <h4 class="fw-bold text-dark">Are you sure?</h4>
                    <p class="text-muted mb-4">
                        You are about to delete warehouse <strong id="deleteWarehouseName" class="text-dark"></strong>
                    </p>
                    <form id="singleDeleteForm" action="" method="POST">
                        @csrf
                        @method('DELETE')
                        <div class="d-flex justify-content-center gap-2">
                            <button type="button" class="btn btn-light rounded-3 px-4" data-bs-dismiss="modal">
                                Cancel
                            </button>
                            <button type="submit" class="btn btn-danger rounded-3 fw-bold px-4">Yes, Delete It</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <!-- Import Excel Modal -->
    <div class="modal fade" id="importExcelModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content rounded-4 border-0 shadow">
                <div class="modal-header border-bottom-0 pb-0">
                    <h5 class="modal-title fw-bold">Import Warehouses from Excel</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form action="{{ route('warehouses.import') }}" method="POST" enctype="multipart/form-data">
                    @csrf
                    <div class="modal-body p-4">
                        <div class="mb-3">
                            <label class="form-label fw-semibold">Choose Excel File (.xlsx, .xls, .csv)</label>
                            <input type="file" name="excel_file" class="form-control" required />
                        </div>
                        <div class="bg-light rounded-3 small text-muted p-3">
                            <strong class="d-block text-dark mb-1">Expected Excel Columns:</strong>
                            <code>branch_id</code>, <code>name</code>
                        </div>
                    </div>
                    <div class="modal-footer border-top-0 pt-0">
                        <button type="button" class="btn btn-secondary rounded-3 px-4" data-bs-dismiss="modal">
                            Cancel
                        </button>
                        <button type="submit" class="btn btn-primary rounded-3 px-4">Upload & Import</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const searchInput = document.getElementById('liveSearchInput');
            const searchForm = document.getElementById('autoSearchForm');
            const listWrap = document.getElementById('listWrap');
            const filterForm = document.getElementById('filterForm');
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

            // Filter form: bring along the latest search text
            filterForm.addEventListener('submit', function () {
                filterForm.elements['search'].value = searchInput.value.trim();
            });

            /* =====================================================
       TABLE BUTTONS
       These listen on the whole page (document), NOT on each checkbox,
       so they keep working after the live search replaces the table.
       ===================================================== */

            // Show / hide the red "Delete Selected" button
            function toggleBulkState() {
                const bulkDeleteBtn = document.getElementById('bulkDeleteBtn');
                const checkedCount = document.querySelectorAll('.warehouse-checkbox:checked').length;
                if (bulkDeleteBtn) {
                    bulkDeleteBtn.classList.toggle('d-none', checkedCount === 0);
                }
            }

            document.addEventListener('change', function (e) {
                if (e.target.id === 'selectAll') {
                    document.querySelectorAll('.warehouse-checkbox').forEach((cb) => (cb.checked = e.target.checked));
                    toggleBulkState();
                } else if (e.target.classList.contains('warehouse-checkbox')) {
                    toggleBulkState();
                }
            });
        });

        function changePerPage(value) {
            const url = new URL(window.location.href);
            url.searchParams.set('per_page', value);
            url.searchParams.set('page', 1);
            window.location.href = url.toString();
        }

        function confirmDelete(id, name) {
            document.getElementById('deleteWarehouseName').textContent = '"' + name + '"';
            const form = document.getElementById('singleDeleteForm');
            form.action = '/warehouses/' + id;
            const deleteModal = new bootstrap.Modal(document.getElementById('deleteConfirmModal'));
            deleteModal.show();
        }

        function exportSelectedWarehouses() {
            const checkedboxes = document.querySelectorAll('.warehouse-checkbox:checked');
            const selectedIds = Array.from(checkedboxes).map((cb) => cb.value);

            if (selectedIds.length === 0) {
                alert('Please select at least one warehouse to export.');
                return;
            }

            window.location.href = "{{ route('warehouses.export') }}?ids=" + selectedIds.join(',');
        }
    </script>
@endsection
