<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\Product;
use App\Models\Sale;
use App\Models\SaleItem;
use Carbon\Carbon;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        // range for the chart and the cards: 7 / 30 / 90 days (default 7)
        $range = (string) $request->input('days', 'today');
        $range = in_array($range, ['today', '7', '30', '90', 'all'], true) ? $range : 'today';

        $to = Carbon::today()->endOfDay();

        if ($range === 'all') {
            $firstSale = Sale::min('date');
            $from = $firstSale ? Carbon::parse($firstSale)->startOfDay() : Carbon::today()->startOfDay();
        } elseif ($range === 'today') {
            $from = Carbon::today()->startOfDay();
        } else {
            $from = Carbon::today()->subDays((int) $range - 1)->startOfDay();
        }

        $days = (int) $from->diffInDays(Carbon::today()) + 1;   // today = 1  // number of days in the range

        // ---------- stat cards ----------
        // ---------- sales chart ----------
        $chartLabels = [];
        $chartData = [];

        if ($range === 'today') {
            // today: one point per HOUR (00:00 - 23:00)
            $hourly = Sale::whereBetween('date', [$from, $to])
                ->selectRaw('EXTRACT(HOUR FROM date)::int as h, SUM(grand_total) as total')
                ->groupBy('h')
                ->pluck('total', 'h');

            for ($h = 0; $h < 24; $h++) {
                $chartLabels[] = sprintf('%02d:00', $h);
                $chartData[] = round((float) ($hourly[$h] ?? 0), 2);
            }
        } elseif ($days > 90) {
            // long range: one point per MONTH
            $monthly = Sale::whereBetween('date', [$from, $to])
                ->selectRaw("TO_CHAR(date, 'YYYY-MM') as d, SUM(grand_total) as total")
                ->groupBy('d')
                ->pluck('total', 'd');

            $cursor = $from->copy()->startOfMonth();
            while ($cursor <= $to) {
                $chartLabels[] = $cursor->format('M Y');
                $chartData[] = round((float) ($monthly[$cursor->format('Y-m')] ?? 0), 2);
                $cursor->addMonth();
            }
        } else {
            // 7 / 30 / 90 days: one point per DAY
            $daily = Sale::whereBetween('date', [$from, $to])
                ->selectRaw('DATE(date)::text as d, SUM(grand_total) as total')
                ->groupBy('d')
                ->pluck('total', 'd');

            for ($i = 0; $i < $days; $i++) {
                $day = $from->copy()->addDays($i);
                $chartLabels[] = $day->format('d M');
                $chartData[] = round((float) ($daily[$day->toDateString()] ?? 0), 2);
            }
        }
        // ---------- stat cards ----------
        $rangeSales = Sale::whereBetween('date', [$from, $to]);

        $stats = [
            'today_sales' => Sale::whereBetween('date', [Carbon::today()->startOfDay(), $to])->sum('grand_total'),
            'range_sales' => (clone $rangeSales)->sum('grand_total'),
            'range_count' => (clone $rangeSales)->count(),
            'total_balance' => Sale::sum('balance'),            // money customers still owe
            'customers' => Customer::count(),
            'products' => Product::count(),
        ];
        // ---------- payment status (doughnut) ----------
        $statusCounts = Sale::whereBetween('date', [$from, $to])
            ->selectRaw('payment_status, COUNT(*) as c')
            ->groupBy('payment_status')
            ->pluck('c', 'payment_status');

        $statusData = [
            (int) ($statusCounts['paid'] ?? 0),
            (int) ($statusCounts['partial'] ?? 0),
            (int) ($statusCounts['pending'] ?? 0),
        ];

        // ---------- top 5 selling products in the range ----------
        $topProducts = SaleItem::with('product')
            ->whereIn('sale_id', Sale::whereBetween('date', [$from, $to])->select('id'))
            ->selectRaw('product_id, SUM(quantity) as qty, SUM(subtotal) as revenue')
            ->groupBy('product_id')
            ->orderByDesc('qty')
            ->limit(5)
            ->get();

        // ---------- low stock (5 or less, still in stock) ----------
        $lowStock = Product::where('quantity', '<=', 5)
            ->orderBy('quantity')
            ->limit(8)
            ->get();

        // ---------- recent sales ----------
        $recentSales = Sale::with('customer')
            ->orderByDesc('id')
            ->limit(5)
            ->get();

        // ---------- top 5 customers in the range ----------
        $topCustomers = Sale::with('customer')
            ->whereBetween('date', [$from, $to])
            ->selectRaw('customer_id, SUM(grand_total) as total')
            ->groupBy('customer_id')
            ->orderByDesc('total')
            ->limit(5)
            ->get();

        $customerLabels = $topCustomers->map(fn ($s) => $s->customer->name ?? 'N/A')->values();
        $customerData = $topCustomers->map(fn ($s) => round((float) $s->total, 2))->values();
        // ---------- combo chart: units sold (bars) + total sales (line), last 6 months ----------
        $monthsBack = 6;
        $cFrom = Carbon::today()->startOfMonth()->subMonths($monthsBack - 1);
        $cTo = Carbon::today()->endOfDay();

        $saleTable = (new Sale)->getTable();
        $itemTable = (new SaleItem)->getTable();

        // units sold per month (from the sale items)
        $unitsByMonth = SaleItem::join($saleTable, "$saleTable.id", '=', "$itemTable.sale_id")
            ->whereBetween("$saleTable.date", [$cFrom, $cTo])
            ->selectRaw("TO_CHAR($saleTable.date, 'YYYY-MM') as m, SUM($itemTable.quantity) as units")
            ->groupBy('m')
            ->pluck('units', 'm');

        // money per month (from the sales)
        $totalByMonth = Sale::whereBetween('date', [$cFrom, $cTo])
            ->selectRaw("TO_CHAR(date, 'YYYY-MM') as m, SUM(grand_total) as total")
            ->groupBy('m')
            ->pluck('total', 'm');

        $comboLabels = $comboUnits = $comboTotals = [];
        for ($i = 0; $i < $monthsBack; $i++) {
            $month = $cFrom->copy()->addMonths($i);
            $key = $month->format('Y-m');

            $comboLabels[] = $month->format('M');
            $comboUnits[] = (int) ($unitsByMonth[$key] ?? 0);
            $comboTotals[] = round((float) ($totalByMonth[$key] ?? 0), 2);
        }

        return view('dashboard', compact(
            'range', 'days', 'stats', 'chartLabels', 'chartData', 'statusData',
            'topProducts', 'lowStock', 'recentSales', 'customerLabels', 'customerData', 'comboLabels', 'comboUnits', 'comboTotals'
        ));
    }
}
