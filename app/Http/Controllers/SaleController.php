<?php

namespace App\Http\Controllers;

use App\Exports\SalesExport;
// use App\Imports\SalesImport;
use App\Models\Branch;
use App\Models\Customer;
use App\Models\Product;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\SalePayment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Maatwebsite\Excel\Facades\Excel;
use Illuminate\Support\Facades\Auth;
class SaleController extends Controller
{
    public function index(Request $request)
    {
        $perPage = $request->get('per_page', 20);
        $search = trim($request->input('search'));
        $query = Sale::with(['customer', 'branch', 'items.product', 'returns']);
        if ($search) {
            $query->where('reference_no', 'ILIKE', "%{$search}%")
                ->orWhere('payment_status', 'ILIKE', "%{$search}%")
                ->orWhere('branch_id', 'ILIKE', "%{$search}%")
                ->orWhereHas('customer', function ($q) use ($search) {
                    $q->where('name', 'ILIKE', "%{$search}%");
                });
        }
        if ($request->filled('branch_id')) {
            $query->where('branch_id', $request->branch_id);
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
        $branches = Branch::orderBy('name')->get();
        $allSales = Sale::orderBy('reference_no')->get(['id', 'reference_no']);
        $customers = Customer::orderBy('name')->get();
        $sales = Sale::orderBy('reference_no')->get();
        $sales = $query->orderBy('date', 'desc')
            ->paginate($perPage === 'all' ? Sale::count() : (int) $perPage)
            ->withQueryString();

        $stats = [
            'total_sales' => Sale::count(),
            'grand_total' => Sale::sum('grand_total'),
            'total_paid' => Sale::sum('paid'),
            'total_balance' => Sale::sum('balance'),
        ];

        return view('sales.index', compact('sales', 'allSales', 'branches', 'customers', 'stats', 'perPage', 'search'));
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

    public function create()
    {
        $customers = Customer::all();
        $products = Product::all();

        // Include branches/warehouses only if models exist
        $branches = class_exists('\App\Models\Branch') ? Branch::all() : collect();

        $referenceNo = $this->nextReferenceNo();

        return view('sales.create', compact('customers', 'products', 'branches', 'referenceNo'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'reference_no' => 'required|string|max:50|unique:tbl_sales,reference_no',
            'branch_id' => 'required|exists:tbl_branches,id',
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

        // 3. save
        DB::beginTransaction();
        try {
            $sale = Sale::create([
                'reference_no' => $request->reference_no,
                'branch_id' => $request->branch_id,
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
                    'user_id'        => Auth::id() ?? 0,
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
                $subtotal = $item['quantity'] * $item['unit_price'];

                SaleItem::create([
                    'sale_id' => $sale->id,
                    'product_id' => $item['product_id'],
                    'quantity' => $item['quantity'],
                    'unit_price' => $item['unit_price'],
                    'subtotal' => $subtotal,
                ]);

                $product = Product::find($item['product_id']);
                if ($product) {
                    $product->decrement('quantity', $item['quantity']);
                }
            }

            DB::commit();

            return redirect()->route('sales.index')->with('success', 'Sale completed successfully!');
        } catch (\Exception $e) {
            DB::rollBack();

            return redirect()->back()->with('error', 'Failed to save sale: '.$e->getMessage())->withInput();
        }
    }

    public function show(int $id)
    {

        $sale = Sale::with(['customer', 'branch', 'items.product.unit'])->findOrFail($id);

        return view('sales.show', compact('sale'));
    }

    public function edit($id)
    {
        $sale = Sale::findOrFail($id);
        $customers = Customer::all();
        $products = Product::all();
        $branches = Branch::all();

        return view('sales.edit', compact('sale', 'customers', 'products', 'branches'));
    }

    public function update(Request $request, $id)
    {
        $sale = Sale::findOrFail($id);

        $request->validate([
            'branch_id' => 'required|exists:tbl_branches,id',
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
            // Restore product quantities from the original sale
            foreach ($sale->items as $item) {
                $product = Product::find($item->product_id);
                if ($product) {
                    $product->increment('quantity', $item->quantity);
                }
            }

            // Delete existing sale items
            $sale->items()->delete();

            // Update sale details
            $sale->update([
                'branch_id' => $request->branch_id,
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

            // Create new sale items and update product quantities
            foreach ($request->items as $item) {
                $subtotal = $item['quantity'] * $item['unit_price'];

                SaleItem::create([
                    'sale_id' => $sale->id,
                    'product_id' => $item['product_id'],
                    'quantity' => $item['quantity'],
                    'unit_price' => $item['unit_price'],
                    'subtotal' => $subtotal,
                ]);

                $product = Product::find($item['product_id']);
                if ($product) {
                    $product->decrement('quantity', $item['quantity']);
                }
            }

            DB::commit();

            return redirect()->route('sales.index')->with('success', 'Sale updated successfully!');
        } catch (\Exception $e) {
            DB::rollBack();

            return redirect()->back()->with('error', 'Failed to update sale: '.$e->getMessage())->withInput();
        }
    }

    public function destroy($id)
    {
        $sale = Sale::findOrFail($id);
        $sale->items()->delete();
        $sale->payments()->delete();   // the payment history goes with the sale
        $sale->delete();

        return redirect()->route('sales.index')->with('success', 'Sale record deleted successfully!');
    }

    public function export(Request $request)
    {
        $selectedIds = array_filter(explode(',', $request->query('ids', '')));

        if (empty($selectedIds)) {
            return redirect()->back()->with('error', 'Please select at least one sale to export.');
        }

        $fileName = 'sales_export_'.now()->format('d_m_Y_H_i_s').'.xlsx';

        return Excel::download(new SalesExport($selectedIds), $fileName);
    }

    // public function import(Request $request){
    //     $request->validate([
    //         'excel_file' => 'required|mimes:xlsx,xls,csv'
    //     ]);
    //     Excel::import(new SalesImport, $request->file('excel_file'));
    //     return redirect()->route('sales.index')->with('success', 'Sales data imported successfully!');
    // }
}
