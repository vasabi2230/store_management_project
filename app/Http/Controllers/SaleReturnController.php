<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\SalePayment;
use App\Models\SaleReturn;
use App\Models\SaleReturnItem;
use App\Models\Customer;
use App\Exceptions\InsufficientStockException;
use App\Services\StockService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SaleReturnController extends Controller
{
    public function __construct(private StockService $stock)
    {
    }

    /** A staff member only sees the sales / returns of his own branch. */
    private function ownBranchOnly($query)
    {
        $user = Auth::user();

        if ($user && ! $user->isAdmin()) {
            $user->branch_id ? $query->where('branch_id', $user->branch_id) : $query->whereRaw('1 = 0');
        }

        return $query;
    }

    // ------------------------------------------------------------------
    // LIST
    // ------------------------------------------------------------------
   public function index(Request $request)
    {
        $search = trim((string) $request->input('search'));

        $query = $this->ownBranchOnly(SaleReturn::with(['customer', 'sale']));

        if ($search !== '') {
            $query->where(function ($mainQuery) use ($search) {
                $mainQuery->where('reference_no', 'ILIKE', "%{$search}%")
                    ->orWhereHas('sale', function ($q) use ($search) {
                        $q->where('reference_no', 'ILIKE', "%{$search}%");
                    })
                    ->orWhereHas('customer', function ($q) use ($search) {
                        $q->where('name', 'ILIKE', "%{$search}%");
                    });
            });
        }

        if ($request->filled('reference_no')) {
            $query->where('reference_no', 'ILIKE', '%' . $request->reference_no . '%');
        }

        if ($request->filled('customer_id')) {
            $query->where('customer_id', $request->customer_id);
        }

        $stats = [
            'count' => SaleReturn::count(),
            'total' => (float) SaleReturn::sum('total'),
        ];

        $allSales = $this->ownBranchOnly(Sale::query())->orderBy('reference_no')->get(['id', 'reference_no']);
        $customers = Customer::orderBy('name')->get();

        $count = (clone $query)->count();
        $perPage = $request->input('per_page', 10);
        $perPage = $perPage === 'all'
            ? max($count, 1)
            : (in_array((int) $perPage, [10, 25, 50, 100], true) ? (int) $perPage : 10);

        $returns = $query->orderByDesc('reference_no')
            ->paginate($perPage)
            ->withQueryString();

        return view('returns.index', compact('returns', 'allSales', 'customers', 'stats', 'search'));
    }

    // ------------------------------------------------------------------
    // CREATE FORM: pick the invoice, then the page shows what can still be returned
    // ------------------------------------------------------------------
    public function create(Request $request)
    {
        $sales = $this->ownBranchOnly(Sale::with('customer'))->orderByDesc('id')
            ->get(['id', 'reference_no', 'customer_id']);

        $sale = null;
        $rows = [];
        $discountRatio = 0;

        if ($request->filled('sale_id')) {
            $sale = Sale::with(['customer', 'items.product.unit'])->findOrFail($request->sale_id);
            abort_unless(Auth::user()->canAccessBranch($sale->branch_id), 403, 'This sale belongs to another branch.');
            $discountRatio = $this->discountRatio($sale);
            $returned = $this->returnedBySaleItem($sale->id);
            $nextReferenceNo = $this->nextReferenceNo(); 
            foreach ($sale->items as $item) {
                $done = (float) ($returned[$item->id] ?? 0);

                $rows[] = [
                    'item' => $item,
                    'returned' => $done,
                    'left' => max((float) $item->quantity - $done, 0),
                ];
            }
        }

        return view('returns.create', compact('sales', 'sale', 'rows', 'discountRatio', 'nextReferenceNo'));
    }

    // ------------------------------------------------------------------
    // SAVE: stock goes BACK (+), the money goes DOWN (-), the sale status changes
    // ------------------------------------------------------------------
    public function store(Request $request)
    {
        $request->validate([
            'sale_id' => 'required|exists:tbl_sales,id',
            'date' => 'required|date',
            'note' => 'nullable|string',
            'items' => 'required|array',
            'items.*.sale_item_id' => 'required|integer',
            'items.*.quantity' => 'nullable|numeric|min:0',
        ]);

        // only the lines where a quantity was typed
        $lines = collect($request->items)
            ->filter(fn ($line) => (float) ($line['quantity'] ?? 0) > 0);

        if ($lines->isEmpty()) {
            throw ValidationException::withMessages([
                'items' => 'Enter a return quantity for at least one product.',
            ]);
        }

        $saleReturn = DB::transaction(function () use ($request, $lines) {
            // lock the sale so two people cannot return the same goods at the same time
            $sale = Sale::lockForUpdate()->findOrFail($request->sale_id);
            abort_unless(Auth::user()->canAccessBranch($sale->branch_id), 403, 'This sale belongs to another branch.');
            $saleItems = SaleItem::with('product')->where('sale_id', $sale->id)->get()->keyBy('id');
            $returned = $this->returnedBySaleItem($sale->id);

            // ---- 1. the goods ----
            $gross = 0;
            $rows = [];

            foreach ($lines as $line) {
                $saleItem = $saleItems->get((int) $line['sale_item_id']);

                if (! $saleItem) {
                    throw ValidationException::withMessages([
                        'items' => 'One of the products does not belong to this invoice.',
                    ]);
                }

                $qty = round((float) $line['quantity'], 2);
                $left = round((float) $saleItem->quantity - (float) ($returned[$saleItem->id] ?? 0), 2);

                if ($qty > $left) {
                    throw ValidationException::withMessages([
                        'items' => ($saleItem->product->name ?? 'Product').': you can return at most '.$left.'.',
                    ]);
                }

                $subtotal = round($qty * (float) $saleItem->unit_price, 2);
                $gross += $subtotal;

                $rows[] = [
                    'sale_item_id' => $saleItem->id,
                    'product_id' => $saleItem->product_id,
                    'quantity' => $qty,
                    'unit_price' => $saleItem->unit_price,
                    'subtotal' => $subtotal,
                ];
            }

            // ---- 2. the money of the return (the invoice discount is shared out) ----
            $gross = round($gross, 2);
            $discount = round($gross * $this->discountRatio($sale), 2);
            $net = round($gross - $discount, 2);

            // ---- 3. what happens to the invoice ----
            // the customer owes less; if he already paid more than the new total, the extra is refunded
            $grandNow = round((float) $sale->grand_total, 2);
            $paidNow = round((float) ($sale->getRawOriginal('paid') ?? 0), 2);
            $grandNew = max(round($grandNow - $net, 2), 0);
            $refund = max(round($paidNow - $grandNew, 2), 0);
            $paidNew = round($paidNow - $refund, 2);

            $saleReturn = SaleReturn::create([
                'reference_no' => $this->nextReferenceNo(),
                'sale_id' => $sale->id,
                'customer_id' => $sale->customer_id,
                'branch_id' => $sale->branch_id,
                'date' => $request->date,
                'subtotal' => $gross,
                'discount' => $discount,
                'total' => $net,
                'refund_amount' => $refund,
                'note' => $request->note,
            ]);

            // ---- 4. stock + (the goods go back into the warehouse they were sold from) ----
            foreach ($rows as $row) {
                SaleReturnItem::create($row + ['sale_return_id' => $saleReturn->id]);

                $this->stock->restoreReturned($sale, (int) $row['product_id'], (float) $row['quantity'], $saleReturn->id);
            }

            // ---- 5. money - and the sale status (completed / partial_return / returned) ----
            $sale->forceFill([
                'grand_total' => $grandNew,
                'paid_amount' => $paidNew,
                'paid' => $paidNew,
                'balance' => round($grandNew - $paidNew, 2),
                'payment_status' => Sale::statusFor($paidNew, $grandNew),
                'sale_status' => $this->saleStatusFor($sale),
            ])->save();

            // ---- 6. money - (the refund shows in the payment history as a minus) ----
            if ($refund > 0) {
                SalePayment::create([
                    // 'user_id'        => auth()->id() ?? 0,
                    'date' => now(),
                    'reference_no' => SalePayment::nextReferenceNo(),
                    'transaction' => 'sale',
                    'transaction_id' => $sale->id,
                    'discount' => 0,
                    'amount' => -$refund,
                    'note' => $this->refundNote($saleReturn),
                    'paid_by' => 'cash',
                ]);
            }

            return $saleReturn;
        });

        return redirect()
            ->route('sale-returns.show', $saleReturn->id)
            ->with('success', 'Return '.$saleReturn->reference_no.' saved: stock added back and the invoice was reduced.');
    }

    // ------------------------------------------------------------------
    // RETURN INVOICE
    // ------------------------------------------------------------------
    public function show($id)
    {
        $saleReturn = SaleReturn::with(['customer', 'sale', 'branch', 'items.product.unit'])->findOrFail($id);
        abort_unless(Auth::user()->canAccessBranch($saleReturn->branch_id), 403, 'This return belongs to another branch.');

        return view('returns.show', compact('saleReturn'));
    }

    // ------------------------------------------------------------------
    // DELETE: everything goes back the way it was
    // ------------------------------------------------------------------
    public function destroy($id)
    {
        $saleReturn = SaleReturn::with('items')->findOrFail($id);
        abort_unless(Auth::user()->canAccessBranch($saleReturn->branch_id), 403, 'This return belongs to another branch.');

        try {
        DB::transaction(function () use ($saleReturn) {
            $sale = Sale::lockForUpdate()->find($saleReturn->sale_id);
            $note = $this->refundNote($saleReturn);
            $total = (float) $saleReturn->total;
            $refund = (float) $saleReturn->refund_amount;

            // stock - (the goods leave the warehouses again)
            $this->stock->releaseReturn($saleReturn);

            $saleReturn->items()->delete();
            $saleReturn->delete();

            // money + (the invoice gets its value back, the refund is cancelled) and the status is worked out again
            if ($sale) {
                $grandNew = round((float) $sale->grand_total + $total, 2);
                $paidNew = round((float) ($sale->getRawOriginal('paid') ?? 0) + $refund, 2);

                $sale->forceFill([
                    'grand_total' => $grandNew,
                    'paid_amount' => $paidNew,
                    'paid' => $paidNew,
                    'balance' => round($grandNew - $paidNew, 2),
                    'payment_status' => Sale::statusFor($paidNew, $grandNew),
                    'sale_status' => $this->saleStatusFor($sale),
                ])->save();

                SalePayment::where('transaction', 'sale')
                    ->where('transaction_id', $sale->id)
                    ->where('note', $note)
                    ->delete();
            }
        });
        } catch (InsufficientStockException $e) {
            return back()->with('error', 'This return cannot be deleted because the goods were sold again. '.$e->getMessage());
        }

        return redirect()->route('sale-returns.index')
            ->with('success', 'Return deleted: stock taken out again and the invoice was restored.');
    }

    // ------------------------------------------------------------------
    // helpers
    // ------------------------------------------------------------------

    /** RN-0001, RN-0002 ... (highest number after the "-" plus one) */
    private function nextReferenceNo(): string
    {
        $max = SaleReturn::selectRaw("MAX(CAST(SUBSTRING(reference_no FROM '([0-9]+)$') AS INTEGER)) AS max_no")
            ->value('max_no');

        return 'RN-'.str_pad(((int) $max) + 1, 4, '0', STR_PAD_LEFT);
    }

    /** The note of the refund payment (also used to find it again when the return is deleted). */
    private function refundNote(SaleReturn $saleReturn): string
    {
        return 'Refund for return '.$saleReturn->reference_no;
    }
    /**
     * completed      = nothing was returned
     * partial_return = some of the goods were returned
     * returned       = all of the goods were returned
     */
    private function saleStatusFor(Sale $sale): string
    {
        $sold = (float) SaleItem::where('sale_id', $sale->id)->sum('quantity');

        $returned = (float) DB::table('tbl_sale_return_items as ri')
            ->join('tbl_sale_returns as r', 'r.id', '=', 'ri.sale_return_id')
            ->where('r.sale_id', $sale->id)
            ->sum('ri.quantity');

        if ($returned <= 0) {
            return 'completed';
        }

        return $returned >= $sold ? 'returned' : 'partial_return';
    }

    /** The part of the invoice that was a discount, as a number from 0 to 1 (20% discount = 0.2). */
    private function discountRatio(Sale $sale): float
    {
        $total = (float) $sale->total;

        if ($total <= 0) {
            return 0.0;
        }

        $discount = (float) $sale->discount_percent > 0
            ? $total * (float) $sale->discount_percent / 100
            : (float) $sale->discount_dollar;

        return min(max($discount / $total, 0), 1);
    }

    /** How much of each invoice line was already returned: [sale_item_id => qty] */
    private function returnedBySaleItem(int $saleId)
    {
        return DB::table('tbl_sale_return_items as ri')
            ->join('tbl_sale_returns as r', 'r.id', '=', 'ri.sale_return_id')
            ->where('r.sale_id', $saleId)
            ->groupBy('ri.sale_item_id')
            ->selectRaw('ri.sale_item_id, SUM(ri.quantity) as qty')
            ->pluck('qty', 'sale_item_id');
    }
}
