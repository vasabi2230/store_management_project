<?php

namespace App\Http\Controllers;

use App\Exports\StockExport;
use App\Models\Branch;
use App\Models\Category;
use App\Models\Product;
use App\Models\Stock;
use App\Models\Warehouse;
use Illuminate\Http\Request;
use Maatwebsite\Excel\Facades\Excel;

/**
 * The stock of every product in every warehouse, grouped by branch.
 * Everybody with the "Stock" permission can see ALL branches (and export them).
 */
class StockController extends Controller
{
    /** The warehouses shown as columns (after the branch / warehouse filter). */
    private function columns(Request $request)
    {
        $query = Warehouse::with('branch')->orderBy('branch_id')->orderBy('id');

        if ($request->filled('branch_id')) {
            $query->where('branch_id', $request->branch_id);
        }
        if ($request->filled('warehouse_id')) {
            $query->where('id', $request->warehouse_id);
        }

        return $query->get();
    }

    /** The products of the page with every filter (used by the screen AND the Excel export). */
    private function filtered(Request $request, array $warehouseIds, int $lowAt)
    {
        $query = Product::with(['category', 'unit']);

        if ($s = trim((string) $request->input('search'))) {
            $query->where(function ($q) use ($s) {
                $q->where('name', 'ILIKE', "%{$s}%")->orWhere('code', 'ILIKE', "%{$s}%");
            });
        }
        if ($request->filled('category_id')) {
            $query->where('category_id', $request->category_id);
        }

        // in / low / out of stock - counted over the warehouses that are shown
        $in = $warehouseIds ? implode(',', array_map('intval', $warehouseIds)) : 'NULL';
        $shown = "COALESCE((SELECT SUM(s.quantity) FROM tbl_stocks s WHERE s.product_id = tbl_products.id AND s.warehouse_id IN ({$in})), 0)";

        switch ($request->input('stock')) {
            case 'out':
                $query->whereRaw("{$shown} <= 0");
                break;
            case 'low':
                $query->whereRaw("{$shown} > 0 AND {$shown} <= ?", [$lowAt]);
                break;
            case 'in':
                $query->whereRaw("{$shown} > 0");
                break;
        }

        return $query;
    }

    /** [product_id => [warehouse_id => quantity]] */
    private function cells($productIds, array $warehouseIds): array
    {
        $cells = [];

        foreach (Stock::whereIn('product_id', $productIds)->whereIn('warehouse_id', $warehouseIds)->get() as $row) {
            $cells[$row->product_id][$row->warehouse_id] = (float) $row->quantity;
        }

        return $cells;
    }

    public function index(Request $request)
    {
        $lowAt = max((int) $request->input('low_at', 5), 0);
        $warehouses = $this->columns($request);
        $warehouseIds = $warehouses->pluck('id')->all();

        $query = $this->filtered($request, $warehouseIds, $lowAt);

        $count = (clone $query)->count();
        $perPage = $request->input('per_page', 10);
        $perPage = $perPage === 'all'
            ? max($count, 1)
            : (in_array((int) $perPage, [10, 25, 50, 100], true) ? (int) $perPage : 10);

        $products = (clone $query)->orderBy('name')->paginate($perPage)->withQueryString();
        $cells = $this->cells($products->pluck('id'), $warehouseIds);

        // footer: the total of every warehouse over ALL filtered products (not only this page)
        $columnTotals = Stock::whereIn('warehouse_id', $warehouseIds)
            ->whereIn('product_id', (clone $query)->select('tbl_products.id'))
            ->selectRaw('warehouse_id, SUM(quantity) as qty')
            ->groupBy('warehouse_id')
            ->pluck('qty', 'warehouse_id')
            ->map(fn ($v) => (float) $v)
            ->all();

        $branches = Branch::orderBy('name')->get();
        $allWarehouses = Warehouse::orderBy('name')->get(['id', 'name', 'branch_id']);
        $categories = Category::orderBy('name')->get();

        return view('stock.index', compact(
            'products', 'warehouses', 'cells', 'columnTotals', 'branches', 'allWarehouses', 'categories', 'lowAt', 'count'
        ));
    }

    /** Excel: same filters as the screen, ALL pages. */
    public function export(Request $request)
    {
        $lowAt = max((int) $request->input('low_at', 5), 0);
        $warehouses = $this->columns($request);
        $warehouseIds = $warehouses->pluck('id')->all();

        $products = $this->filtered($request, $warehouseIds, $lowAt)->orderBy('name')->get();
        $cells = $this->cells($products->pluck('id'), $warehouseIds);

        return Excel::download(
            new StockExport($products, $warehouses, $cells),
            'stock-report-'.now()->format('Ymd-His').'.xlsx'
        );
    }
}
