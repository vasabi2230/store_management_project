<?php

namespace App\Http\Controllers;

use App\Models\Sale;
use App\Models\SalePayment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use App\Models\Customer;
use App\Exports\SalePaymentsExport;
use Maatwebsite\Excel\Facades\Excel;
use Illuminate\Support\Facades\Auth;
class SalePaymentController extends Controller
{
    /** the payment methods in the dropdown - change this list as you like */
    public const METHODS = [
        'cash'   => 'Cash',
        'bank'   => 'Bank Transfer',
        'card'   => 'Card',
        'mobile' => 'Mobile Payment',
        'other'  => 'Other',
    ];

    // List of ALL sale payments (every sale)
// List of ALL sale payments (every sale)
public function list(Request $request)
{
    $query = SalePayment::with('sale.customer')
        ->where('transaction', 'sale');

    // live search box
    if ($request->filled('search')) {
        $s = $request->search;
        $query->where(function ($q) use ($s) {
            $q->where('reference_no', 'ilike', "%{$s}%")
              ->orWhere('note', 'ilike', "%{$s}%")
              ->orWhereHas('sale', function ($sq) use ($s) {
                  $sq->where('reference_no', 'ilike', "%{$s}%")
                     ->orWhereHas('customer', fn ($cq) => $cq->where('name', 'ilike', "%{$s}%"));
              });
        });
    }

    // filter panel
    if ($request->filled('customer_id')) {
        $query->whereHas('sale', fn ($q) => $q->where('customer_id', $request->customer_id));
    }
    if ($request->filled('reference_no')) {
        $query->whereHas('payments', fn ($q) => $q->where('reference_no', $request->reference_no));
    }
    $selectedMethods = array_filter((array) $request->input('method', []));
    if ($selectedMethods) {
        $query->whereIn('paid_by', $selectedMethods);
    }
    if ($request->filled('start_date')) {
        $query->where('date', '>=', $request->start_date);
    }
    if ($request->filled('end_date')) {
        $query->where('date', '<=', $request->end_date);
    }

    // stats (they follow the filters)
    $count = (clone $query)->count();
    $total = round((float) (clone $query)->sum('amount'), 2);
    $stats = [
        'total_payments' => $count,
        'total_received' => $total,
        'average'        => $count ? round($total / $count, 2) : 0,
        'sales_count'    => (clone $query)->distinct()->count('transaction_id'),
    ];

    // per page (10, 25, 50, 100 or all)
    $perPage = $request->input('per_page', 10);
    $perPage = $perPage === 'all' ? max($count, 1) : (int) $perPage;

    $payments = $query->orderByDesc('date')->orderByDesc('id')
        ->paginate($perPage)
        ->withQueryString();

    $methods   = self::METHODS;
    $customers = Customer::orderBy('name')->get();
    $sales     = Sale::orderByDesc('id')->get(['id', 'reference_no']);

    return view('payments.salepayment', compact('payments', 'methods', 'stats', 'customers', 'sales'));
}

    // Payment history + "add payment" form of ONE sale
    public function index($id)
    {
        $sale = Sale::with([
            'customer',
            'payments' => fn ($q) => $q->orderBy('date')->orderBy('id'),
        ])->findOrFail($id);

        $methods = self::METHODS;

        return view('sales.payments', compact('sale', 'methods'));
    }

    // Add a payment
    public function store(Request $request, $id)
    {
        $data = $request->validate([
            'date'   => 'required|date',
            'amount' => 'required|numeric|min:0.01',
            'method' => 'required|in:' . implode(',', array_keys(self::METHODS)),
            'note'   => 'nullable|string|max:255',
        ]);

        // one transaction + lock on the sale, so two clicks cannot pay the same balance twice
        DB::transaction(function () use ($id, $data) {
            $sale = Sale::lockForUpdate()->findOrFail($id);

            $grandTotal = round((float) $sale->grand_total, 2);
            $alreadyPaid = round((float) $sale->payments()->sum('amount'), 2);
            $balance = round($grandTotal - $alreadyPaid, 2);
            $amount = round((float) $data['amount'], 2);

            if ($amount > $balance) {
                throw ValidationException::withMessages([
                    'amount' => $balance <= 0
                        ? 'This sale is already fully paid.'
                        : 'The amount ($' . number_format($amount, 2) . ') cannot be more than the balance ($' . number_format($balance, 2) . ').',
                ]);
            }

            SalePayment::create([
                'user_id'        => Auth::id() ?? 0,
                'date'           => $data['date'],
                'reference_no'   => SalePayment::nextReferenceNo(),
                'transaction'    => 'sale',
                'transaction_id' => $sale->id,
                'discount'       => 0,
                'amount'         => $amount,
                'note'           => $data['note'] ?? null,
                'paid_by'        => $data['method'],
            ]);

            $sale->syncPayments();   // paid, balance and payment status are recalculated
        });

        return redirect()->route('sales.payments', $id)->with('success', 'Payment added successfully!');
    }

    // Delete a payment (for a mistake)
    public function destroy($id, $paymentId)
    {
        $payment = SalePayment::where('transaction_id', $id)->findOrFail($paymentId);

        DB::transaction(function () use ($payment, $id) {
            $payment->delete();
            Sale::findOrFail($id)->syncPayments();
        });

        return redirect()->route('sales.payments', $id)->with('success', 'Payment deleted.');
    }
    public function export(Request $request)
{
    $selectedIds = array_filter(explode(',', $request->query('ids', '')));

    if (empty($selectedIds)) {
        return redirect()->back()->with('error', 'Please select at least one payment to export.');
    }

    $fileName = 'Sale_payments_export_' . now()->format('d_m_Y_H_i_s') . '.xlsx';

    return Excel::download(new SalePaymentsExport($selectedIds), $fileName);
}
}