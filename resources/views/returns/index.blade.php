@extends('layouts.app')

@section('title', 'Sale Returns - Store Manager')

@section('content')
    @push('styles')
        <style>
            /* pager: ‹ 1 2 ····· ALL › (you can move this to the layout so every page shares it) */
            .report-pager {
                display: inline-flex;
                border: 1px solid #dee2e6;
                border-radius: 12px;
                overflow: hidden;
            }
            .report-pager .page-link {
                min-width: 46px;
                height: 40px;
                display: flex;
                align-items: center;
                justify-content: center;
                border: 0;
                border-radius: 0 !important;
                color: #2f6df6;
                font-size: 1rem;
                box-shadow: none;
            }
            .report-pager .page-item.active .page-link {
                background: #2f6df6;
                color: #fff;
            }
            .report-pager .page-item.disabled .page-link {
                background: #fff;
                color: #212529;
            }
            .report-pager .page-item:first-child.disabled .page-link,
            .report-pager .page-item:last-child.disabled .page-link {
                background: #e9ecef;
                color: #555;
            }
            .report-pager .page-item.dots .page-link {
                letter-spacing: 1px;
                border-left: 1px solid #adb5bd;
            }
            .report-pager .page-item.all .page-link {
                font-weight: 700;
                padding: 0 18px;
                border-left: 1px solid #adb5bd;
                border-right: 1px solid #adb5bd;
            }
            .report-pager .page-item.all.active .page-link {
                color: #fff;
            }

            /* ===== return invoice popup ===== */
            #returnModalBody #return-area {
                box-shadow: none !important;
            }

            /* ===== printing from the popup: print ONLY the invoice ===== */
            @media print {
                body > *:not(#returnDetailModal) {
                    display: none !important;
                }
                .modal-backdrop {
                    display: none !important;
                }

                html,
                body {
                    background: #fff !important;
                    height: auto !important;
                    min-height: 0 !important;
                }

                #returnDetailModal {
                    position: static !important;
                    display: block !important;
                    overflow: visible !important;
                }
                #returnDetailModal .modal-dialog {
                    max-width: 100% !important;
                    margin: 0 !important;
                    height: auto !important;
                    min-height: 0 !important;
                }
                #returnDetailModal .modal-content {
                    border: 0 !important;
                    border-radius: 0 !important;
                    box-shadow: none !important;
                    background: #fff !important;
                }
                #returnDetailModal .modal-body {
                    overflow: visible !important;
                    padding: 0 !important;
                }
                #returnModalBody #return-area {
                    border-radius: 0 !important;
                }
                .d-print-none {
                    display: none !important;
                }

                * {
                    -webkit-print-color-adjust: exact;
                    print-color-adjust: exact;
                }
                @page {
                    size: A4;
                    margin: 0;
                }
            }
        </style>
    @endpush
    <div class="card mb-3 border-0 shadow-sm" style="border-radius: 0.5rem">
        <div class="card-header d-flex justify-content-between align-items-center">
            <div>
                <h3 class="fw-bold text-dark mb-0">Sale Returns</h3>
                <span class="text-muted small">Goods that customers brought back. The stock is added back automatically.</span>
            </div>
            <div class="d-flex align-items-center gap-3">
                <div class="dropdown">
                    <button 
                    class="btn btn-outline-secondary btn-sm dropdown-toggle"
                    data-bs-toggle="dropdown"
                    type="button">
                        <i class="fa-solid fa-bolt me-1"></i> Action
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end">
                        {{-- <li>   
                            <a href="{{ route('sale-returns.create') }}" class="dropdown-item">
                            <i class="fa-solid fa-plus me-1"></i> New Return
                            </a>
                        </li> --}}
                        <li><a href="" class="dropdown-item"><i class="fa-solid fa-file-lines me-2"></i>Export To Excel File</a></li>
                    </ul>
                    </div>
                <button
                    class="menu-toggle btn btn-outline-secondary btn-sm"
                    data-bs-toggle="collapse"
                    data-bs-target="#filterPanel"
                    type="button">
                    <i class="fa-solid fa-sliders me-1"></i>
                    <i class="bi bi-chevron-down chevron"></i>
                </button>
            </div>
        </div>
        <div class="collapse" id="filterPanel">
            <div class="card-body">
                <form action="{{route('sale-returns.index')}}" method="get">
                      <div class="row g-3 mb-3">
                        <div class="col-md-4">
                            <label for="customer_id" class="form-label fw-semibold">Customer</label>
                            <select name="customer_id" class="form-select js-example-basic-single form-control">
                                <option value="">Select Customer</option>
                                @foreach ($customers as $customer)
                                    <option
                                        value="{{ $customer->id }}"
                                        {{ request('customer_id') == $customer->id ? 'selected' : '' }}
                                    >
                                        {{ $customer->name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                      </div>
                            <div class="d-flex mt-4 gap-2">
                        <button type="submit" class="btn btn-primary">
                            <i class="fa-solid fa-magnifying-glass me-1"></i> Submit
                        </button>
                        <a
                            href="{{ route('sale-returns.index', ['per_page' => request('per_page', 10)]) }}"
                            class="btn btn-outline-secondary"
                        >
                            <i class="fa-solid fa-rotate-left me-1"></i> Reset
                        </a>
                    </div>
                </form>
            </div>
        </div>
    </div>
    @if (session('error'))
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <i class="fa-solid fa-triangle-exclamation me-2"></i>{{ session('error') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    {{-- summary --}}
    <div class="row g-3 mb-3">
        <div class="col-md-3">
            <div class="card border-0 p-3 shadow-sm">
                <small class="text-muted fw-bold">Total Returns</small>
                <h4 class="fw-bold text-dark mb-0">{{ number_format($stats['count']) }}</h4>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card border-0 p-3 shadow-sm">
                <small class="text-muted fw-bold">Returned Value</small>
                <h4 class="fw-bold text-danger mb-0">${{ number_format($stats['total'], 2) }}</h4>
            </div>
        </div>
    </div>

    {{-- ONE card: search bar on top, table below --}}
    <div class="card border-0 shadow-sm">
        <div class="card-body border-bottom">
            <div class="row align-items-center justify-content-between g-2">
                {{-- Show per page (NOT inside a form, so it can never clash with the search form) --}}
                <div class="d-flex align-items-center col-auto gap-2">
                    <label for="perPageSelect" class="fw-semibold text-secondary small mb-0">Show</label>
                    <select
                        id="perPageSelect"
                        class="form-select form-select-sm"
                        style="width: 80px"
                        onchange="changePerPage(this.value)"
                    >
                        @foreach (['10', '25', '50', '100', 'all'] as $n)
                            <option value="{{ $n }}" {{ request('per_page', '10') == $n ? 'selected' : '' }}>
                                {{ $n === 'all' ? 'All' : $n }}
                            </option>
                        @endforeach
                    </select>
                </div>

                {{-- Live search: ONE form only (a form inside another form is not allowed in HTML) --}}
                <div class="col-md-4">
                    <form id="autoSearchForm" action="{{ route('sale-returns.index') }}" method="GET" class="m-0">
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
                                placeholder="Search return, invoice or customer..."
                                value="{{ request('search') }}"
                                autocomplete="off"
                            />
                        </div>
                    </form>
                </div>
            </div>
        </div>

        {{-- listWrap = the part that the live search refreshes. It must be an id, and it holds the table AND the pager. --}}
        <div id="listWrap">
            <div class="table-responsive">
                <table class="table-hover mb-0 table align-middle">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-3">NO</th>
                            <th>Return</th>
                            <th>Date</th>
                            <th>Invoice</th>
                            <th>Customer</th>
                            <th class="text-end">Total</th>
                            <th class="text-center">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($returns as $r)
                            <tr>
                                <td class="text-muted fw-bold ps-3">{{ $returns->firstItem() + $loop->index }}</td>
                                <td>
                                    {{-- opens the invoice POPUP (the href is only a fallback if JavaScript fails) --}}
                                    <a
                                        href="{{ route('sale-returns.show', $r->id) }}"
                                        class="view-return-btn fw-bold text-primary text-decoration-none"
                                        data-url="{{ route('sale-returns.show', $r->id) }}"
                                    >
                                        <i class="fa-solid fa-rotate-left"></i> {{ $r->reference_no }}
                                    </a>
                                </td>
                                <td>{{ $r->date ? $r->date->format('d-m-y H:i') : '' }}</td>
                                <td>{{ $r->sale->reference_no ?? 'N/A' }}</td>
                                <td>{{ $r->customer->name ?? 'N/A' }}</td>
                                <td class="fw-bold text-danger text-end">${{ number_format($r->total, 2) }}</td>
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
                                                    href="{{ route('sale-returns.show', $r->id) }}"
                                                    class="dropdown-item view-return-btn"
                                                    data-url="{{ route('sale-returns.show', $r->id) }}"
                                                >
                                                    <i class="fa-solid fa-file-invoice me-2"></i> View Invoice
                                                </a>
                                            </li>
                                            <li><hr class="dropdown-divider" /></li>
                                            <li>
                                                <form
                                                    action="{{ route('sale-returns.destroy', $r->id) }}"
                                                    method="POST"
                                                    onsubmit="return confirm('Delete {{ $r->reference_no }}? The stock will be taken out again.')"
                                                >
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="dropdown-item text-danger">
                                                        <i class="fa-solid fa-trash me-2"></i> Delete Return
                                                    </button>
                                                </form>
                                            </li>
                                        </ul>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="text-muted py-4 text-center">No returns found.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($returns->total() > 0)
                <div class="card-footer border-top-0 bg-white py-3">
                    <div class="d-flex justify-content-between align-items-center">
                        <div class="small text-muted">
                            Showing {{ $returns->firstItem() }} to {{ $returns->lastItem() }} of {{ $returns->total() }} results
                        </div>
                        {{ $returns->links('pagination::bootstrap-4') }}
                    </div>
                </div>
            @endif
        </div>
        {{-- end of listWrap --}}
    </div>
    {{-- end of card --}}

    {{-- ONE invoice popup. Its body is filled by JavaScript when you click a return number --}}
    <div class="modal fade" id="returnDetailModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg modal-dialog-scrollable">
            <div class="modal-content rounded-4 border-0 shadow">
                <div class="modal-header border-bottom-0 d-print-none">
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>

                <div class="modal-body pt-0" id="returnModalBody">
                    {{-- the return invoice is placed here --}}
                </div>

                <div class="modal-footer border-top-0 d-print-none">
                    <button type="button" class="btn btn-primary" onclick="window.print()">
                        <i class="fa-solid fa-print me-1"></i> Print
                    </button>
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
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

            // Load a URL in the background and replace only the table + pager
            function loadList(url) {
                fetch(url)
                    .then((response) => response.text())
                    .then((html) => {
                        const newList = new DOMParser().parseFromString(html, 'text/html').getElementById('listWrap');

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
       RETURN INVOICE POPUP
       ===================================================== */
            const modalEl = document.getElementById('returnDetailModal');
            document.body.appendChild(modalEl); // top level of the page, so printing can hide everything else
            const modal = new bootstrap.Modal(modalEl);
            const modalBody = document.getElementById('returnModalBody');
            let lastClick = 0; // ignores an old answer if you click another return quickly

            // Listens on the whole page, so it still works after the live search replaces the table
            document.addEventListener('click', function (e) {
                const link = e.target.closest('.view-return-btn');
                if (!link) return;
                e.preventDefault();

                const thisClick = ++lastClick;

                modalBody.innerHTML =
                    '<div class="text-center py-5"><div class="spinner-border text-primary"></div></div>';
                modal.show();

                // asks the invoice page for its HTML and keeps only the #return-area part
                fetch(link.dataset.url)
                    .then((response) => {
                        if (!response.ok) throw new Error('HTTP ' + response.status);
                        return response.text();
                    })
                    .then((html) => {
                        if (thisClick !== lastClick) return;

                        const page = new DOMParser().parseFromString(html, 'text/html');
                        const invoice = page.getElementById('return-area');
                        if (!invoice) throw new Error('return-area not found');

                        modalBody.innerHTML = invoice.outerHTML;
                    })
                    .catch(() => {
                        if (thisClick !== lastClick) return;
                        modalBody.innerHTML =
                            '<div class="alert alert-danger mb-0">Could not load the return invoice.</div>';
                    });
            });
        });

        /* Used by onclick="..." in the HTML, so it must be OUTSIDE DOMContentLoaded */
        function changePerPage(value) {
            const url = new URL(window.location.href);
            url.searchParams.set('per_page', value);
            url.searchParams.set('page', 1);
            window.location.href = url.toString();
        }
    </script>
@endsection
