@extends('layouts.app')

@section('title', 'Dashboard - Store Manager')

@section('content')
    <div class="card mb-3 border-0 shadow-sm">
        <div class="card-header d-flex justify-content-between align-items-center">
            <div>
                <h3 class="fw-bold text-dark mb-0">Dashboard</h3>
                <span class="text-muted small">Overview of your store</span>
            </div>

            {{-- range filter: 7 / 30 / 90 days --}}
            <form method="GET" action="{{ route('dashboard') }}">
                <select name="days" class="form-select form-select-sm" onchange="this.form.submit()" style="width: 160px">
                    @foreach (['today' => 'Today', '7' => 'Last 7 days', '30' => 'Last 30 days', '90' => 'Last 90 days', 'all' => 'All time'] as $value => $label)
                        <option value="{{ $value }}" {{ $range === (string) $value ? 'selected' : '' }}>
                            {{ $label }}
                        </option>
                    @endforeach
                </select>
            </form>
        </div>

        <!-- Stat cards -->
        <div class="row g-3 mb-4 card-body">
            <div class="col-md-3">
                <div class="card h-100 border-0 p-3 shadow-sm">
                    <small class="text-muted fw-bold"><i class="fa-solid fa-sun me-1"></i> Today's Sales</small>
                    <h4 class="fw-bold text-primary mb-0">${{ number_format($stats['today_sales'], 2) }}</h4>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card h-100 border-0 p-3 shadow-sm">
                    <small class="text-muted fw-bold"><i class="fa-solid fa-chart-line me-1"></i> Sales ({{ $days }}
                        days)</small>
                    <h4 class="fw-bold text-success mb-0">${{ number_format($stats['range_sales'], 2) }}</h4>
                    <small class="text-muted">{{ $stats['range_count'] }} invoices</small>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card h-100 border-0 p-3 shadow-sm">
                    <small class="text-muted fw-bold"><i class="fa-solid fa-hand-holding-dollar me-1"></i> Total Balance
                        Due</small>
                    <h4 class="fw-bold text-danger mb-0">${{ number_format($stats['total_balance'], 2) }}</h4>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card h-100 border-0 p-3 shadow-sm">
                    <small class="text-muted fw-bold"><i class="fa-solid fa-users me-1"></i> Customers / Products</small>
                    <h4 class="fw-bold text-dark mb-0">{{ $stats['customers'] }} / {{ $stats['products'] }}</h4>
                </div>
            </div>
        </div>

        <!-- Charts -->
        <div class="row g-3 mb-4">
            <div class="col-lg-12">
                <div class="card h-100 border-0 shadow-sm">
                    <div class="card-body">
                        <h6 class="fw-bold mb-3">Sales (Grand Total)</h6>
                        <div style="height: 300px"><canvas id="salesChart"></canvas></div>
                    </div>
                </div>
            </div>
            <div class="col-lg-12">
                <div class="card h-100 border-0 shadow-sm">
                    <div class="card-body">
                        <div style="height: 360px"><canvas id="comboChart"></canvas></div>
                    </div>
                </div>
            </div>
            <div class="col-lg-4">
                <div class="card h-100 border-0 shadow-sm">
                    <div class="card-body">
                        <h6 class="fw-bold mb-3">Payment Status</h6>
                        <div style="height: 300px"><canvas id="statusChart"></canvas></div>
                    </div>
                </div>
            </div>
            <div class="col-lg-8">
                <div class="card h-100 border-0 shadow-sm">
                    <div class="card-body">
                        <h6 class="fw-bold mb-3">Top 5 Customers</h6>
                        <div style="height: 300px"><canvas id="customerChart"></canvas></div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Tables -->
        <div class="row g-3 mb-4">
            <div class="col-lg-4">
                <div class="card h-100 border-0 shadow-sm">
                    <div class="card-header fw-bold bg-white">Top Selling Products</div>
                    <div class="table-responsive">
                        <table class="table-sm mb-0 table align-middle">
                            <thead class="table-light">
                                <tr>
                                    <th>Product</th>
                                    <th class="text-end">Qty</th>
                                    <th class="text-end">Revenue</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($topProducts as $row)
                                    <tr>
                                        <td>{{ $row->product->name ?? 'Deleted product' }}</td>
                                        <td class="text-end">{{ $row->qty }}</td>
                                        <td class="text-end">${{ number_format($row->revenue, 2) }}</td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="3" class="text-muted py-3 text-center">No sales yet.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <div class="col-lg-4">
                <div class="card h-100 border-0 shadow-sm">
                    <div class="card-header fw-bold bg-white">Low Stock</div>
                    <div class="table-responsive">
                        <table class="table-sm mb-0 table align-middle">
                            <thead class="table-light">
                                <tr>
                                    <th>Product</th>
                                    <th class="text-end">Stock</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($lowStock as $p)
                                    <tr>
                                        <td>[{{ $p->code }}] {{ $p->name }}</td>
                                        <td class="text-end">
                                            <span
                                                class="badge {{ $p->quantity <= 0 ? 'bg-danger' : 'bg-warning text-dark' }}">
                                                {{ $p->quantity <= 0 ? 'Out of stock' : $p->quantity }}
                                            </span>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="2" class="text-muted py-3 text-center">
                                            All products have enough stock.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <div class="col-lg-4">
                <div class="card h-100 border-0 shadow-sm">
                    <div class="card-header d-flex justify-content-between align-items-center bg-white">
                        <span class="fw-bold">Recent Sales</span>
                        <a href="{{ route('sales.index') }}" class="small text-decoration-none">View all</a>
                    </div>
                    <div class="table-responsive">
                        <table class="table-sm mb-0 table align-middle">
                            <thead class="table-light">
                                <tr>
                                    <th>Reference</th>
                                    <th>Customer</th>
                                    <th class="text-end">Total</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($recentSales as $sale)
                                    <tr>
                                        <td>{{ $sale->reference_no }}</td>
                                        <td>{{ $sale->customer->name ?? 'N/A' }}</td>
                                        <td class="text-end">${{ number_format($sale->grand_total, 2) }}</td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="3" class="text-muted py-3 text-center">No sales yet.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            new Chart(document.getElementById('comboChart'), {
                type: 'bar',
                data: {
                    labels: @json($comboLabels), // date (month) on the bottom
                    datasets: [{
                            label: 'Unit',
                            data: @json($comboUnits),
                            backgroundColor: '#2F5F85',
                            yAxisID: 'y',
                            borderRadius: 4,
                        },
                        {
                            label: 'Sales ($)',
                            data: @json($comboTotals),
                            backgroundColor: '#ED7D31',
                            yAxisID: 'y1',
                            borderRadius: 4,
                        },
                    ],
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        title: {
                            display: true,
                            text: 'Unit & Sales by Month',
                            font: {
                                size: 20,
                                weight: 'bold'
                            }
                        },
                        legend: {
                            position: 'bottom'
                        },
                        tooltip: {
                            callbacks: {
                                label: (ctx) =>
                                    ctx.dataset.yAxisID === 'y1' ?
                                    ' Sales: $' + ctx.parsed.y.toLocaleString() :
                                    ' Unit: ' + ctx.parsed.y.toLocaleString(),
                            },
                        },
                    },
                    scales: {
                        x: {
                            grid: {
                                display: false
                            }
                        },
                        y: {
                            beginAtZero: true,
                            position: 'left',
                            title: {
                                display: true,
                                text: 'Unit'
                            },
                        },
                        y1: {
                            beginAtZero: true,
                            position: 'right',
                            title: {
                                display: true,
                                text: 'Sales ($)'
                            },
                            ticks: {
                                callback: (v) => '$' + v.toLocaleString()
                            },
                            grid: {
                                drawOnChartArea: false
                            },
                        },
                    },
                },
            });
            new Chart(document.getElementById('customerChart'), {
                type: 'bar',
                data: {
                    labels: @json($customerLabels),
                    datasets: [{
                        label: 'Sales ($)',
                        data: @json($customerData),
                        backgroundColor: ['#0d6efd', '#198754', '#ffc107', '#fd7e14', '#6f42c1'],
                        borderRadius: 6,
                    }, ],
                },
                options: {
                    indexAxis: 'y', // horizontal bars
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            display: false
                        },
                        tooltip: {
                            callbacks: {
                                label: (ctx) => ' $' + ctx.parsed.x.toLocaleString()
                            }
                        },
                    },
                    scales: {
                        x: {
                            beginAtZero: true,
                            ticks: {
                                callback: (v) => '$' + v
                            }
                        },
                    },
                },
            });
            // Sales line chart
            new Chart(document.getElementById('salesChart'), {
                type: 'line',
                data: {
                    labels: @json($chartLabels),
                    datasets: [{
                        label: 'Sales ($)',
                        data: @json($chartData),
                        borderColor: '#0d6efd',
                        backgroundColor: 'rgba(13,110,253,.12)',
                        fill: true,
                        tension: 0.3,
                    }, ],
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            display: false
                        }
                    },
                    scales: {
                        y: {
                            beginAtZero: true
                        }
                    },
                },
            });

            // Payment status doughnut: paid / partial / pending
            new Chart(document.getElementById('statusChart'), {
                type: 'doughnut',
                data: {
                    labels: ['Paid', 'Partial', 'Pending'],
                    datasets: [{
                        data: @json($statusData),
                        backgroundColor: ['#198754', '#ffc107', '#dc3545'],
                    }, ],
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            position: 'bottom'
                        }
                    },
                },
            });
        });
    </script>
@endsection
