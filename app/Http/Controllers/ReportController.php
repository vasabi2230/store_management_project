<?php

namespace App\Http\Controllers;

use App\Exports\SalesReportExport;
use App\Exports\ProductsReportExport;
use App\Exports\CustomersReportExport;
use App\Exports\CustomersReportV2Export;
use App\Exports\SalesReportV2Export;
use App\Models\Category;
use App\Models\Customer;
use App\Models\Product;
use App\Models\Sale;
use App\Models\Warehouse;
use App\Models\Branch;
use App\Models\Unit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Facades\Excel;
class ReportController extends Controller
{
    /**
     * ASSUMPTION: the names in tbl_sale_items. Change them here if your table differs.
     * (tbl_purchase_items uses purchase_id / product_id / quantity, as in PurchaseController.)
     */
    private const SALE_ITEMS_TABLE = 'tbl_sale_items';

    private const ITEM_SALE_ID = 'sale_id';

    private const ITEM_PRODUCT_ID = 'product_id';

    private const ITEM_QTY = 'quantity';

    // ------------------------------------------------------------------
    // SALES REPORT (screen + Excel export share the same filters)
    // ------------------------------------------------------------------

    /** The sales query with every filter of the report applied. */
    private function salesFilter(Request $request)
    {
        $query = Sale::with('customer');

        if ($request->filled('customer_id')) {
            $query->where('customer_id', $request->customer_id);
        }
        if ($request->filled('reference_no')) {
            $query->where('reference_no', $request->reference_no);
        }
        $statuses = array_filter((array) $request->input('payment_status', []));
        if ($statuses) {
            $query->whereIn('payment_status', $statuses);
        }
        if ($request->filled('start_date')) {
            $query->where('date', '>=', $request->start_date);
        }
        if ($request->filled('end_date')) {
            $query->where('date', '<=', $request->end_date);
        }

        // only the sales that contain the chosen product
        if ($request->filled('product_id')) {
            $query->whereIn('tbl_sales.id',
                DB::table(self::SALE_ITEMS_TABLE)
                    ->select(self::ITEM_SALE_ID)
                    ->where(self::ITEM_PRODUCT_ID, $request->product_id)
            );
        }

        return $query;
    }

    /** Adds the "qty" column to every sale (only the chosen product, if one is selected). */
    private function withQty($query, $productId)
    {
        return $query->select('tbl_sales.*')->selectSub(
            DB::table(self::SALE_ITEMS_TABLE)
                ->selectRaw('COALESCE(SUM('.self::ITEM_QTY.'), 0)')
                ->whereColumn(self::ITEM_SALE_ID, 'tbl_sales.id')
                ->when($productId, fn ($q) => $q->where(self::ITEM_PRODUCT_ID, $productId)),
            'qty'
        );
    }

    public function sales(Request $request)
    {
        $query = $this->salesFilter($request);
        $productId = $request->input('product_id');

        // totals of ALL filtered rows (not only the current page)
        $totals = [
            'count' => (clone $query)->count(),
            'total' => (float) (clone $query)->sum('total'),
            'shipping' => (float) (clone $query)->sum('shipping'),
            // discount in dollars: a % discount is worked out on the sale's Total
            'discount' => (float) (clone $query)->sum(DB::raw('CASE WHEN COALESCE(discount_percent, 0) > 0 THEN total * discount_percent / 100 ELSE COALESCE(discount_dollar, 0) END')),
            'grand_total' => (float) (clone $query)->sum('grand_total'),
            'paid' => (float) (clone $query)->sum('paid'),
            'balance' => (float) (clone $query)->sum('balance'),
        ];

        $totals['qty'] = (float) DB::table(self::SALE_ITEMS_TABLE)
            ->when($productId, fn ($q) => $q->where(self::ITEM_PRODUCT_ID, $productId))
            ->whereIn(self::ITEM_SALE_ID, (clone $query)->select('tbl_sales.id'))
            ->sum(self::ITEM_QTY);

        $this->withQty($query, $productId);

        $perPage = $request->input('per_page', 10);
        $perPage = $perPage === 'all' ? max($totals['count'], 1) : (int) $perPage;

        $sales = $query->orderByDesc('date')->orderByDesc('id')
            ->paginate($perPage)
            ->withQueryString();
        $customers = Customer::orderBy('name')->get();
        $references = Sale::orderByDesc('id')->pluck('reference_no');
        $products = Product::orderBy('name')->get(['id', 'code', 'name']);

        return view('reports.salesreport', compact('sales', 'totals', 'customers', 'references', 'products'));
    }

    /** Excel export of the Sales report: same filters as the screen, ALL pages. */
    // public function exportSales(Request $request)
    // {
    //     $productId = $request->input('product_id');

    //     $sales = $this->withQty($this->salesFilter($request), $productId)
    //         ->orderByDesc('date')->orderByDesc('id')
    //         ->get();

    //     // product names of each invoice (only the chosen product, if one is selected)
    //     $names = DB::table(self::SALE_ITEMS_TABLE.' as i')
    //         ->join('tbl_products as p', 'p.id', '=', 'i.'.self::ITEM_PRODUCT_ID)
    //         ->whereIn('i.'.self::ITEM_SALE_ID, $sales->pluck('id'))
    //         ->when($productId, fn ($q) => $q->where('i.'.self::ITEM_PRODUCT_ID, $productId))
    //         ->groupBy('i.'.self::ITEM_SALE_ID)
    //         ->selectRaw('i.'.self::ITEM_SALE_ID." as sale_id, GROUP_CONCAT(DISTINCT p.name ORDER BY p.name SEPARATOR ', ') as names")
    //         ->pluck('names', 'sale_id');

    //     $fileName = 'sales_report_'.now()->format('d_m_Y_H_i_s').'.xlsx';

    //     return Excel::download(new SalesReportExport($sales, $names), $fileName);
    // }

    // ------------------------------------------------------------------
    // PRODUCT / STOCK REPORT:  Old stock + IN - OUT = Balance
    // ------------------------------------------------------------------
    public function products(Request $request)
    {
        $lowAt = max((int) $request->input('low_at', 5), 0);
        $from = $request->filled('start_date') ? $request->start_date : null;
        $to = $request->filled('end_date') ? $request->end_date : null;
        $search = trim($request->input('search'));
        $query = Product::with(['category', 'unit', 'branch', 'warehouses']);
        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'ILIKE', "%{$search}%")
                    ->orWhere('code', 'ILIKE', "%{$search}%")
                    ->orWhereHas('category', function ($catQuery) use ($search) {
                        $catQuery->where('name', 'ILIKE', "%{$search}%");
                    })
                    ->orWhereHas('unit', function ($unitQuery) use ($search) {
                        $unitQuery->where('name', 'ILIKE', "%{$search}%");
                    })
                    ->orWhereHas('branch', function ($branchQuery) use ($search) {
                        $branchQuery->where('name', 'ILIKE', "%{$search}%");
                    })
                    ->orWhereHas('warehouses', function ($warehouseQuery) use ($search) {
                        $warehouseQuery->where('name', 'ILIKE', "%{$search}%");
                    });
                

                if (in_array(strtolower($search), ['n/a', 'na'], true)) {
                    $q->orWhereNull('name')
                        ->orWhereNull('category_id')
                        ->orWhereNull('unit_id')
                        ->orWhereNull('branch_id')
                        ->orWhereNull('warehouses_id');
                }
            });
        }
        switch ($request->input('stock')) {
            case 'out':
                $query->where('quantity', '<=', 0);
                break;
            case 'low':
                $query->where('quantity', '>', 0)->where('quantity', '<=', $lowAt);
                break;
            case 'in':
                $query->where('quantity', '>', 0);
                break;
        }

        // movement of ALL filtered products (so the footer totals cover every page)
        $all = (clone $query)->get(['id', 'quantity', 'cost']);
        $ids = $all->pluck('id');

        // IN = purchases, OUT = sales
        $inSince = $this->qtyByProduct('tbl_purchase_items', 'tbl_purchases', 'purchase_id', 'product_id', 'quantity', $ids, $from, null);
        $outSince = $this->qtyByProduct(self::SALE_ITEMS_TABLE, 'tbl_sales', self::ITEM_SALE_ID, self::ITEM_PRODUCT_ID, self::ITEM_QTY, $ids, $from, null);
        $inPeriod = $this->qtyByProduct('tbl_purchase_items', 'tbl_purchases', 'purchase_id', 'product_id', 'quantity', $ids, $from, $to);
        $outPeriod = $this->qtyByProduct(self::SALE_ITEMS_TABLE, 'tbl_sales', self::ITEM_SALE_ID, self::ITEM_PRODUCT_ID, self::ITEM_QTY, $ids, $from, $to);

        $move = [];
        $totals = ['count' => $all->count(), 'old' => 0.0, 'in' => 0.0, 'out' => 0.0, 'balance' => 0.0, 'value' => 0.0];

        foreach ($all as $p) {
            $current = (float) $p->quantity;

            // stock before the start date = stock now, minus what came in since, plus what went out since
            $old = $current - (float) ($inSince[$p->id] ?? 0) + (float) ($outSince[$p->id] ?? 0);
            $in = (float) ($inPeriod[$p->id] ?? 0);
            $out = (float) ($outPeriod[$p->id] ?? 0);
            $bal = $old + $in - $out;

            $move[$p->id] = ['old' => $old, 'in' => $in, 'out' => $out, 'balance' => $bal];

            $totals['old'] += $old;
            $totals['in'] += $in;
            $totals['out'] += $out;
            $totals['balance'] += $bal;
            $totals['value'] += $bal * (float) $p->cost;
        }

        $perPage = $request->input('per_page', 10);
        $perPage = $perPage === 'all' ? max($totals['count'], 1) : (int) $perPage;

        
        if ($request->filled('branch_id')){
            $query->where('branch_id', $request->branch_id);
        }
        if ($request->filled('warehouses_id')){
            $query->where('warehouses_id', $request->warehouses_id);
        }
        
        if ($request->filled('name')) {
        $query->where('name', 'ILIKE', '%' . trim((string) $request->name) . '%');
        }

        if ($request->filled('code')) {
            $query->where('code', 'ILIKE', '%' . trim((string) $request->code) . '%');
        }
        if ($request->filled('product_id')) {
            $query->where('id', $request->product_id);
        }

        if ($request->filled('category_id')) {
            $query->where('category_id', $request->category_id);
        }

        if ($request->filled('unit_id')) {
            $query->where('unit_id', $request->unit_id);
        }
        $allProducts = Product::select('id', 'name', 'code')->orderBy('name') ->get();
        $branches = Branch::orderBy('name')->get();
        $warehouses = Warehouse::orderBy('name')->get();
        $categories = Category::orderBy('name')->get();
        $units = Unit::orderBy('name')->get();
        $products = $query->orderBy('category_id', 'asc')
            ->paginate($perPage === 'all' ? Product::count() : (int) $perPage)
            ->withQueryString();

        return view('reports.productsreport', compact('products','branches','warehouses','units','allProducts', 'totals', 'move', 'categories', 'lowAt'));
    }

    // ------------------------------------------------------------------
    // CUSTOMER REPORT: one row per customer
    // ------------------------------------------------------------------
    public function customers(Request $request)
    {
        // quantity per sale, from the sale items (summed once per sale, so nothing is counted twice)
        $qtyPerSale = DB::table(self::SALE_ITEMS_TABLE)
            ->selectRaw(self::ITEM_SALE_ID.' as sale_id, SUM('.self::ITEM_QTY.') as qty')
            ->groupBy(self::ITEM_SALE_ID);

        $query = DB::table('tbl_customers as c')
            ->join('tbl_sales as s', 's.customer_id', '=', 'c.id')
            ->leftJoinSub($qtyPerSale, 'q', 'q.sale_id', '=', 's.id')
            ->when($request->filled('search'), fn ($q) => $q->where('c.name', 'ilike', '%'.trim($request->search).'%'))
            ->when($request->filled('start_date'), fn ($q) => $q->whereDate('s.date', '>=', $request->start_date))
            ->when($request->filled('end_date'), fn ($q) => $q->whereDate('s.date', '<=', $request->end_date))
            ->groupBy('c.id', 'c.name')
            ->selectRaw('c.id, c.name, COUNT(s.id) as invoices,
                         COALESCE(SUM(q.qty), 0) as qty,
                         SUM(s.grand_total) as grand_total,
                         SUM(s.paid) as paid,
                         SUM(s.balance) as balance');

        if ($request->boolean('only_balance')) {
            $query->havingRaw('SUM(s.balance) > 0');
        }

        // totals of ALL customers in this filter (not only the current page)
        $all = (clone $query)->get();
        $totals = [
            'customers' => $all->count(),
            'invoices' => (int) $all->sum('invoices'),
            'qty' => (float) $all->sum('qty'),
            'grand_total' => (float) $all->sum('grand_total'),
            'paid' => (float) $all->sum('paid'),
            'balance' => (float) $all->sum('balance'),
        ];

        $perPage = $request->input('per_page', 10);
        $perPage = $perPage === 'all' ? max($totals['customers'], 1) : (int) $perPage;

        $customers = $query->orderBy('c.name')->paginate($perPage)->withQueryString();

        return view('reports.customersreport', compact('customers', 'totals'));
    }

    // ------------------------------------------------------------------
    // CUSTOMER DETAIL: the invoices of ONE customer
    // ------------------------------------------------------------------
    public function customerInvoices(Request $request, $id)
    {
        $customer = Customer::findOrFail($id);

        $query = Sale::where('customer_id', $customer->id)
            ->select('tbl_sales.*')
            ->selectSub(
                DB::table(self::SALE_ITEMS_TABLE)
                    ->selectRaw('COALESCE(SUM('.self::ITEM_QTY.'), 0)')
                    ->whereColumn(self::ITEM_SALE_ID, 'tbl_sales.id'),
                'items_qty'
            );

        $refs = array_filter((array) $request->input('reference_no', []));
        if ($refs) {
            $query->whereIn('reference_no', $refs);
        }
        $statuses = array_filter((array) $request->input('payment_status', []));
        if ($statuses) {
            $query->whereIn('payment_status', $statuses);
        }
        if ($request->filled('start_date')) {
            $query->whereDate('date', '>=', $request->start_date);
        }
        if ($request->filled('end_date')) {
            $query->whereDate('date', '<=', $request->end_date);
        }

        $all = (clone $query)->get();
        $totals = [
            'invoices' => $all->count(),
            'qty' => (float) $all->sum('items_qty'),
            'grand_total' => (float) $all->sum('grand_total'),
            'paid' => (float) $all->sum(fn ($s) => (float) ($s->getRawOriginal('paid') ?? 0)),
        ];
        $totals['balance'] = $totals['grand_total'] - $totals['paid'];

        $perPage = $request->input('per_page', 10);
        $perPage = $perPage === 'all' ? max($totals['invoices'], 1) : (int) $perPage;

        $sales = $query->orderByDesc('date')->orderByDesc('id')->paginate($perPage)->withQueryString();

         $allSales = Sale::where('customer_id', $customer->id)
        ->orderByDesc('date')->orderByDesc('id')
        ->get(['id', 'reference_no']);
        return view('reports.customerinvoices', compact('customer', "allSales", 'sales', 'totals'));
    }

    /** Sum of item quantity per product, for parents (purchases / sales) dated between $from and $to. */
    private function qtyByProduct(string $itemsTable, string $parentTable, string $fk, string $productCol, string $qtyCol, $ids, ?string $from, ?string $to)
    {
        return DB::table($itemsTable.' as i')
            ->join($parentTable.' as p', 'p.id', '=', 'i.'.$fk)
            ->whereIn('i.'.$productCol, $ids)
            ->when($from, fn ($q) => $q->whereDate('p.date', '>=', $from))
            ->when($to, fn ($q) => $q->whereDate('p.date', '<=', $to))
            ->groupBy('i.'.$productCol)
            ->selectRaw('i.'.$productCol.' as product_id, SUM(i.'.$qtyCol.') as qty')
            ->pluck('qty', 'product_id');
    }

    public function exportSales(Request $request)
{
    return Excel::download(
        new SalesReportExport($request->query()),
        'sales-report-'.now()->format('Ymd-His').'.xlsx'
    );
}
    public function exportProducts(Request $request)
{
    [$query, $lowAt] = $this->productsFilter($request);
    [$move, $totals] = $this->productsMovement($request, $query);

    $products = $query->orderBy('name')->get();

    return Excel::download(
        new ProductsReportExport($products, $move, $totals),
        'product-report-'.now()->format('Ymd-His').'.xlsx'
    );
}

/** The filtered product query (same filters as the screen). */
private function productsFilter(Request $request): array
{
    $lowAt = max((int) $request->input('low_at', 5), 0);
    $query = Product::with('category');

    if ($s = trim((string) $request->input('search'))) {
        $query->where(function ($q) use ($s) {
            $q->where('name', 'ilike', "%{$s}%")->orWhere('code', 'ilike', "%{$s}%");
        });
    }
    if ($request->filled('category_id')) {
        $query->where('category_id', $request->category_id);
    }
    switch ($request->input('stock')) {
        case 'out':
            $query->where('quantity', '<=', 0);
            break;
        case 'low':
            $query->where('quantity', '>', 0)->where('quantity', '<=', $lowAt);
            break;
        case 'in':
            $query->where('quantity', '>', 0);
            break;
    }

    return [$query, $lowAt];
}

/** Old / in / out / balance per product, plus the totals. */
private function productsMovement(Request $request, $query): array
{
    $from = $request->filled('start_date') ? $request->start_date : null;
    $to = $request->filled('end_date') ? $request->end_date : null;

    $all = (clone $query)->get(['id', 'quantity', 'cost']);
    $ids = $all->pluck('id');

    $inSince = $this->qtyByProduct('tbl_purchase_items', 'tbl_purchases', 'purchase_id', 'product_id', 'quantity', $ids, $from, null);
    $outSince = $this->qtyByProduct(self::SALE_ITEMS_TABLE, 'tbl_sales', self::ITEM_SALE_ID, self::ITEM_PRODUCT_ID, self::ITEM_QTY, $ids, $from, null);
    $inPeriod = $this->qtyByProduct('tbl_purchase_items', 'tbl_purchases', 'purchase_id', 'product_id', 'quantity', $ids, $from, $to);
    $outPeriod = $this->qtyByProduct(self::SALE_ITEMS_TABLE, 'tbl_sales', self::ITEM_SALE_ID, self::ITEM_PRODUCT_ID, self::ITEM_QTY, $ids, $from, $to);

    $move = [];
    $totals = ['count' => $all->count(), 'old' => 0.0, 'in' => 0.0, 'out' => 0.0, 'balance' => 0.0, 'value' => 0.0];

    foreach ($all as $p) {
        $old = (float) $p->quantity - (float) ($inSince[$p->id] ?? 0) + (float) ($outSince[$p->id] ?? 0);
        $in = (float) ($inPeriod[$p->id] ?? 0);
        $out = (float) ($outPeriod[$p->id] ?? 0);
        $bal = $old + $in - $out;

        $move[$p->id] = ['old' => $old, 'in' => $in, 'out' => $out, 'balance' => $bal];

        $totals['old'] += $old;
        $totals['in'] += $in;
        $totals['out'] += $out;
        $totals['balance'] += $bal;
        $totals['value'] += $bal * (float) $p->cost;
    }

    return [$move, $totals];
}
public function exportCustomers(Request $request)
{
    $customers = $this->customersQuery($request)->orderBy('c.name')->get();

    return Excel::download(
        new CustomersReportExport($customers),
        'customer-report-'.now()->format('Ymd-His').'.xlsx'
    );
}

/** The customer report query with all filters (same as the screen). */
private function customersQuery(Request $request)
{
    $qtyPerSale = DB::table(self::SALE_ITEMS_TABLE)
        ->selectRaw(self::ITEM_SALE_ID.' as sale_id, SUM('.self::ITEM_QTY.') as qty')
        ->groupBy(self::ITEM_SALE_ID);

    $query = DB::table('tbl_customers as c')
        ->join('tbl_sales as s', 's.customer_id', '=', 'c.id')
        ->leftJoinSub($qtyPerSale, 'q', 'q.sale_id', '=', 's.id')
        ->when($request->filled('search'), fn ($q) => $q->where('c.name', 'ilike', '%'.trim($request->search).'%'))
        ->when($request->filled('start_date'), fn ($q) => $q->whereDate('s.date', '>=', $request->start_date))
        ->when($request->filled('end_date'), fn ($q) => $q->whereDate('s.date', '<=', $request->end_date))
        ->groupBy('c.id', 'c.name')
        ->selectRaw('c.id, c.name, COUNT(s.id) as invoices,
                     COALESCE(SUM(q.qty), 0) as qty,
                     SUM(s.grand_total) as grand_total,
                     SUM(s.paid) as paid,
                     SUM(s.balance) as balance');

    if ($request->boolean('only_balance')) {
        $query->havingRaw('SUM(s.balance) > 0');
    }

    return $query;
}

            public function exportCustomersV2(Request $request)
{
    return Excel::download(
        new CustomersReportV2Export($request->query()),
        'customer-products-report-'.now()->format('Ymd-His').'.xlsx'
    );
}
    public function exportSalesV2(Request $request)
{
    return Excel::download(
        new SalesReportV2Export($request->query()),
        'sales-products-report-'.now()->format('Ymd-His').'.xlsx'
    );
}
        public function exportStaff(Request $request)
{
    $data = app(\App\Http\Controllers\StaffReportController::class)->index($request)->getData();

    return Excel::download(
        new StaffExport($data['rows'], $data['totals']),
        'staff-report-'.now()->format('Ymd-His').'.xlsx'
    );
}
    

}
