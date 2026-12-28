<?php

namespace App\Http\Controllers;

use App\Exceptions\InsufficientStockException;
use App\Exports\SalesExport;
use App\Models\Branch;
use App\Models\Customer;
use App\Models\Product;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\SalePayment;
use App\Models\User;
use App\Services\StockService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Maatwebsite\Excel\Facades\Excel;

class SaleController extends Controller
{
    public function __construct(private StockService $stock)
    {
    }

    // ------------------------------------------------------------------
    // who may see / sell what
    // ------------------------------------------------------------------

    /** A staff member only sees and handles the sales of his own branch. The admin sees everything. */
    private function scoped($query)
    {
        $user = Auth::user();

        if ($user && ! $user->isAdmin()) {
            $user->branch_id
                ? $query->where('branch_id', $user->branch_id)
                : $query->whereRaw('1 = 0');
        }

        return $query;
    }

    private function authorizeSale(Sale $sale): void
    {
        abort_unless(Auth::user()->canAccessBranch($sale->branch_id), 403, 'This sale belongs to another branch.');
    }

    /** The branch a new sale is sold from: the admin chooses it, a staff member always sells from his own. */
    private function sellingBranch(Request $request): int
    {
        $user = Auth::user();

        return (int) ($user->isAdmin() ? $request->input('branch_id') : $user->branch_id);
    }

    // ------------------------------------------------------------------
    // list
    // ------------------------------------------------------------------

    public function index(Request $request)
    {
        $user = $request->user();
        $perPage = $request->get('per_page', 20);
        $search = trim((string) $request->input('search'));

        $query = $this->scoped(Sale::with(['customer', 'branch', 'user', 'items.product', 'returns']));

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('reference_no', 'ILIKE', "%{$search}%")
                    ->orWhere('payment_status', 'ILIKE', "%{$search}%")
                    ->orWhereHas('customer', fn ($c) => $c->where('name', 'ILIKE', "%{$search}%"))
                    ->orWhereHas('branch', fn ($b) => $b->where('name', 'ILIKE', "%{$search}%"))
                    ->orWhereHas('user', fn ($u) => $u->where('name', 'ILIKE', "%{$search}%"));
            });
        }
        if ($request->filled('branch_id')) {
            $query->where('branch_id', $request->branch_id);
        }
        if ($request->filled('user_id')) {
            $query->where('user_id', $request->user_id);
        }
        if ($request->filled('customer_id')) {
            $query->where('customer_id', $request->customer_id);
        }
        if ($request->filled('reference_no')) {
            $query->where('reference_no', 'ILIKE', '%'.$request->reference_no.'%');
        }
        if ($request->filled('start_date')) {
            $query->where('date', '>=', $request->start_date);
        }
        if ($request->filled('end_date')) {
            $query->where('date', '<=', $request->end_date);
        }
        $statuses = array_intersect(
            (array) $request->input('payment_status', []),
            ['pending', 'partial', 'paid']
        );

        if (! empty($statuses)) {
            $query->whereIn('payment_status', $statuses);
        }

        $branches = $user->isAdmin() ? Branch::orderBy('name')->get() : Branch::where('id', $user->branch_id)->get();
        $creators = $user->isAdmin() ? User::orderBy('name')->get(['id', 'name']) : collect();
        $allSales = $this->scoped(Sale::query())->orderBy('reference_no')->get(['id', 'reference_no']);
        $customers = Customer::orderBy('name')->get();

        $count = (clone $query)->count();
        $sales = $query->orderBy('date', 'desc')
            ->paginate($perPage === 'all' ? max($count, 1) : (int) $perPage)
            ->withQueryString();

        $stats = [
            'total_sales' => $this->scoped(Sale::query())->count(),
            'grand_total' => $this->scoped(Sale::query())->sum('grand_total'),
            'total_paid' => $this->scoped(Sale::query())->sum('paid'),
            'total_balance' => $this->scoped(Sale::query())->sum('balance'),
        ];

        return view('sales.index', compact('sales', 'allSales', 'branches', 'creators', 'customers', 'stats', 'perPage', 'search'));
    }

    private function nextReferenceNo(): string
    {
        // highest number after the "-" in any reference (INV-00040, POS-00041 ...)
        $max = Sale::selectRaw("MAX(CAST(SUBSTRING(reference_no FROM '([0-9]+)$') AS INTEGER)) AS max_no")
            ->value('max_no');

        return 'INV/26-'.str_pad(((int) $max) + 1, 5, '0', STR_PAD_LEFT);
    }

    /**
     * pending  = nothing paid yet
     * partial  = paid some of the grand total
     * paid     = paid the whole grand total
     */
    private function paymentStatus(float $paid, float $grandTotal): string
    {
        return Sale::statusFor($paid, $grandTotal);
    }

    /**
     * The money rules in ONE place (used by store() and update()):
     *   - only ONE discount: percent OR dollar, never both
     *   - the discount cannot be more than the total
     *   - grand total = total - discount + shipping
     *   - paid cannot be more than the grand total
     *
     * Throws a ValidationException (so the user goes back to the form with the
     * message and the old input) - call it BEFORE DB::beginTransaction().
     *
     * Returns [discount amount, grand total].
     */
    private function calculateTotals(float $total, float $percent, float $dollar, float $shipping, float $paid): array
    {
        if ($percent > 0 && $dollar > 0) {
            throw ValidationException::withMessages([
                'discount_percent' => 'You can use only one discount: choose Discount (%) or Discount ($), not both.',
            ]);
        }

        $discount = $percent > 0 ? round($total * $percent / 100, 2) : round($dollar, 2);

        if ($discount > $total) {
            throw ValidationException::withMessages([
                'discount_dollar' => 'The discount ($'.number_format($discount, 2).') cannot be more than the total ($'.number_format($total, 2).').',
            ]);
        }

        $grandTotal = round($total - $discount + $shipping, 2);

        if (round($paid, 2) > $grandTotal) {
            throw ValidationException::withMessages([
                'paid_amount' => 'Paid amount ($'.number_format($paid, 2).') cannot be more than the grand total ($'.number_format($grandTotal, 2).').',
            ]);
        }

        return [$discount, $grandTotal];
    }

    // ------------------------------------------------------------------
    // create / store
    // ------------------------------------------------------------------

    public function create()
    {
        $user = Auth::user();

        if (! $user->isAdmin() && ! $user->branch_id) {
            return redirect()->route('sales.index')
                ->with('error', 'Your account has no branch yet. Ask the admin to set your branch, then you can sell.');
        }

        $customers = Customer::orderBy('name')->get();
        $products = Product::with(['category', 'unit'])->orderBy('name')->get();
        $branches = $user->isAdmin() ? Branch::orderBy('name')->get() : Branch::where('id', $user->branch_id)->get();
        $referenceNo = $this->nextReferenceNo();

        // [product_id => [branch_id => stock]]: the form shows the stock of the branch that is selling
        $stockMap = $this->stock->branchStockMap();
        $branchNames = Branch::pluck('name', 'id');
        $myBranchId = $user->isAdmin() ? null : (int) $user->branch_id;

        return view('sales.create', compact('customers', 'products', 'branches', 'referenceNo', 'stockMap', 'branchNames', 'myBranchId'));
    }

    public function store(Request $request)
    {
        $user = Auth::user();

        $request->validate([
            'reference_no' => 'required|string|max:50|unique:tbl_sales,reference_no',
            'branch_id' => $user->isAdmin() ? 'required|exists:tbl_branches,id' : 'nullable',
            'customer_id' => 'required|exists:tbl_customers,id',
            'date' => 'required|date',
            'discount_percent' => 'nullable|numeric|min:0|max:100',
            'discount_dollar' => 'nullable|numeric|min:0',
            'shipping' => 'nullable|numeric|min:0',
            'paid_amount' => 'nullable|numeric|min:0',
            'note' => 'nullable|string',
            'items' => 'required|array|min:1',
            'items.*.product_id' => 'required|exists:tbl_products,id',
            'items.*.quantity' => 'required|numeric|min:1',
            'items.*.unit_price' => 'required|numeric|min:0',
        ]);

        // a staff member always sells from HIS branch (whatever the form says)
        $branchId = $this->sellingBranch($request);
        if (! $branchId) {
            return redirect()->back()->withInput()
                ->with('error', 'Your account has no branch yet. Ask the admin to set your branch, then you can sell.');
        }

        // 1. total of the items (before any discount)
        $total = 0;
        foreach ($request->items as $item) {
            $total += $item['quantity'] * $item['unit_price'];
        }
        $total = round($total, 2);

        // 2. discount + shipping + paid  ->  grand total (rules are checked here)
        $percent = (float) $request->input('discount_percent', 0);
        $dollar = (float) $request->input('discount_dollar', 0);
        $shipping = (float) $request->input('shipping', 0);
        $paid = round((float) $request->input('paid_amount', 0), 2);

        [$discount, $grandTotal] = $this->calculateTotals($total, $percent, $dollar, $shipping, $paid);

        // 3. save (and take the goods out of the branch's warehouses)
        DB::beginTransaction();
        try {
            $sale = Sale::create([
                'reference_no' => $request->reference_no,
                'branch_id' => $branchId,
                'customer_id' => $request->customer_id,
                'date' => $request->date,
                'total' => $total,
                'discount_percent' => $percent,
                'discount_dollar' => $dollar,
                'shipping' => $shipping,
                'note' => $request->note,
                'grand_total' => $grandTotal,
                'paid_amount' => $paid,
                'paid' => $paid,
                'balance' => round($grandTotal - $paid, 2),
                'payment_status' => $this->paymentStatus($paid, $grandTotal),
            ]);
            $sale->forceFill(['user_id' => Auth::id()])->save();

            // the amount paid when the sale is created is the FIRST payment in the history
            if ($paid > 0) {
                SalePayment::create([
                    'user_id' => Auth::id() ?? 0,
                    'date' => now(),
                    'reference_no' => SalePayment::nextReferenceNo(),
                    'transaction' => 'sale',
                    'transaction_id' => $sale->id,
                    'discount' => 0,
                    'amount' => $paid,
                    'note' => 'Payment when the sale was created',
                    'paid_by' => 'cash',
                ]);
            }

            foreach ($request->items as $item) {
                SaleItem::create([
                    'sale_id' => $sale->id,
                    'product_id' => $item['product_id'],
                    'quantity' => $item['quantity'],
                    'unit_price' => $item['unit_price'],
                    'subtotal' => $item['quantity'] * $item['unit_price'],
                ]);

                // stock - : only the warehouses of THIS branch are used
                $this->stock->take((int) $item['product_id'], $branchId, (float) $item['quantity'], 'sale', 'sale', $sale->id);
            }

            DB::commit();

            return redirect()->route('sales.index')->with('success', 'Sale completed successfully!');
        } catch (InsufficientStockException $e) {
            DB::rollBack();

            return redirect()->back()->withInput()
                ->with('error', $e->getMessage())
                ->with('stock_shortage', $e->shortage());
        } catch (\Exception $e) {
            DB::rollBack();

            return redirect()->back()->with('error', 'Failed to save sale: '.$e->getMessage())->withInput();
        }
    }

    // ------------------------------------------------------------------
    // show / edit / update / delete
    // ------------------------------------------------------------------

    public function show(int $id)
    {
        $sale = Sale::with(['customer', 'branch', 'user', 'items.product.unit'])->findOrFail($id);
        $this->authorizeSale($sale);

        return view('sales.show', compact('sale'));
    }

    public function edit($id)
    {
        $sale = Sale::with('items')->findOrFail($id);
        $this->authorizeSale($sale);

        if ($sale->returns()->exists()) {
            return redirect()->route('sales.index')
                ->with('error', 'This sale already has a return, so it cannot be edited any more (the stock would not match).');
        }

        $customers = Customer::all();
        $products = Product::all();
        $branches = Branch::all();

        // what can be sold in this edit = the stock of the branch + what this sale already took
        $stockMap = $this->stock->branchStockMap();
        $own = $sale->items->groupBy('product_id')->map(fn ($rows) => (float) $rows->sum('quantity'));
        $editStock = [];
        foreach ($products as $product) {
            $editStock[$product->id] = (float) ($stockMap[$product->id][$sale->branch_id] ?? 0) + (float) ($own[$product->id] ?? 0);
        }

        return view('sales.edit', compact('sale', 'customers', 'products', 'branches', 'editStock'));
    }

    public function update(Request $request, $id)
    {
        $sale = Sale::with('items')->findOrFail($id);
        $this->authorizeSale($sale);

        if ($sale->returns()->exists()) {
            return redirect()->route('sales.index')
                ->with('error', 'This sale already has a return, so it cannot be edited any more (the stock would not match).');
        }

        $request->validate([
            'customer_id' => 'required|exists:tbl_customers,id',
            'date' => 'required|date',
            'discount_percent' => 'nullable|numeric|min:0|max:100',
            'discount_dollar' => 'nullable|numeric|min:0',
            'shipping' => 'nullable|numeric|min:0',
            'note' => 'nullable|string',
            'items' => 'required|array|min:1',
            'items.*.product_id' => 'required|exists:tbl_products,id',
            'items.*.quantity' => 'required|numeric|min:1',
            'items.*.unit_price' => 'required|numeric|min:0',
        ]);

        // the branch of a sale cannot change: its goods came from that branch's warehouses
        $branchId = (int) ($sale->branch_id ?: $this->sellingBranch($request));
        if (! $branchId) {
            return redirect()->back()->withInput()->with('error', 'This sale has no branch. Choose a branch first.');
        }

        // 1. new total of the items (before any discount)
        $total = 0;
        foreach ($request->items as $item) {
            $total += $item['quantity'] * $item['unit_price'];
        }
        $total = round($total, 2);

        // 2. discount + shipping + paid  ->  grand total (rules are checked here)
        $percent = (float) $request->input('discount_percent', 0);
        $dollar = (float) $request->input('discount_dollar', 0);
        $shipping = (float) $request->input('shipping', 0);
        // the paid amount is managed on the Payments page (sum of the payment history)
        $paid = round((float) $sale->payments()->sum('amount'), 2);

        [$discount, $grandTotal] = $this->calculateTotals($total, $percent, $dollar, $shipping, $paid);

        // 3. save
        DB::beginTransaction();
        try {
            // the goods of the old version go back to the warehouses they came from
            $this->stock->releaseSale($sale);

            $sale->items()->delete();

            $sale->update([
                'branch_id' => $branchId,
                'customer_id' => $request->customer_id,
                'date' => $request->date,
                'total' => $total,
                'discount_percent' => $percent,
                'discount_dollar' => $dollar,
                'shipping' => $shipping,
                'note' => $request->note,
                'grand_total' => $grandTotal,
                'paid_amount' => $paid,
                'paid' => $paid,
                'balance' => round($grandTotal - $paid, 2),
                'payment_status' => $this->paymentStatus($paid, $grandTotal),
            ]);

            foreach ($request->items as $item) {
                SaleItem::create([
                    'sale_id' => $sale->id,
                    'product_id' => $item['product_id'],
                    'quantity' => $item['quantity'],
                    'unit_price' => $item['unit_price'],
                    'subtotal' => $item['quantity'] * $item['unit_price'],
                ]);

                $this->stock->take((int) $item['product_id'], $branchId, (float) $item['quantity'], 'sale', 'sale', $sale->id);
            }

            DB::commit();

            return redirect()->route('sales.index')->with('success', 'Sale updated successfully!');
        } catch (InsufficientStockException $e) {
            DB::rollBack();

            return redirect()->back()->withInput()
                ->with('error', $e->getMessage())
                ->with('stock_shortage', $e->shortage());
        } catch (\Exception $e) {
            DB::rollBack();

            return redirect()->back()->with('error', 'Failed to update sale: '.$e->getMessage())->withInput();
        }
    }

    public function destroy($id)
    {
        $sale = Sale::with('items')->findOrFail($id);
        $this->authorizeSale($sale);

        try {
            DB::transaction(function () use ($sale) {
                // the goods that are still out of the shop go back to their warehouses
                $this->stock->releaseSale($sale);

                $sale->items()->delete();
                $sale->payments()->delete();   // the payment history goes with the sale
                $sale->delete();
            });
        } catch (\Exception $e) {
            return redirect()->route('sales.index')->with('error', 'Delete failed: '.$e->getMessage());
        }

        return redirect()->route('sales.index')->with('success', 'Sale record deleted successfully!');
    }

    public function export(Request $request)
    {
        $selectedIds = array_filter(explode(',', $request->query('ids', '')));

        if (empty($selectedIds)) {
            return redirect()->back()->with('error', 'Please select at least one sale to export.');
        }

        // a staff member can only export the sales of his own branch
        $selectedIds = $this->scoped(Sale::query())->whereIn('id', $selectedIds)->pluck('id')->all();

        if (empty($selectedIds)) {
            return redirect()->back()->with('error', 'You can only export the sales of your own branch.');
        }

        $fileName = 'sales_export_'.now()->format('d_m_Y_H_i_s').'.xlsx';

        return Excel::download(new SalesExport($selectedIds), $fileName);
    }
}
