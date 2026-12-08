<?php

namespace App\Http\Controllers;

use App\Models\Purchase;
use App\Models\PurchasePayment;   // replaces: use App\Models\SalePayment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Facades\Auth;
class PurchasePaymentController extends Controller
{
    // Payment history + "add payment" form of ONE purchase
    public function index($id)
    {
        $purchase = Purchase::with([
            'supplier',
            'payments' => fn ($q) => $q->orderBy('date')->orderBy('id'),
        ])->findOrFail($id);

        $methods = SalePaymentController::METHODS;

        return view('purchases.payments', compact('purchase', 'methods'));
    }

    // Add a payment
    public function store(Request $request, $id)
    {
        $data = $request->validate([
            'date' => 'required|date',
            'amount' => 'required|numeric|min:0.01',
            'method' => 'required|in:'.implode(',', array_keys(SalePaymentController::METHODS)),
            'note' => 'nullable|string|max:255',
        ]);

        DB::transaction(function () use ($id, $data) {
            $purchase = Purchase::lockForUpdate()->findOrFail($id);

            $grandTotal = round((float) $purchase->grand_total, 2);
            $alreadyPaid = round((float) $purchase->payments()->sum('amount'), 2);
            $balance = round($grandTotal - $alreadyPaid, 2);
            $amount = round((float) $data['amount'], 2);

            if ($amount > $balance) {
                throw ValidationException::withMessages([
                    'amount' => $balance <= 0
                        ? 'This purchase is already fully paid.'
                        : 'The amount ($'.number_format($amount, 2).') cannot be more than the balance ($'.number_format($balance, 2).').',
                ]);
            }

            PurchasePayment::create([
                'user_id' => Auth::id() ?? 0,
                'date' => $data['date'],
                'reference_no' => PurchasePayment::nextReferenceNo(),
                'transaction' => 'purchase',
                'transaction_id' => $purchase->id,
                'discount' => 0,
                'amount' => $amount,
                'note' => $data['note'] ?? null,
                'paid_by' => $data['method'],
            ]);

            $purchase->syncPayments();
        });

        return redirect()->route('purchases.payments', $id)->with('success', 'Payment added successfully!');
    }

    // Delete a payment (for a mistake)
    public function destroy($id, $paymentId)
    {
        $payment = PurchasePayment::where('transaction_id', $id)->findOrFail($paymentId)
            ->where('transaction_id', $id)
            ->findOrFail($paymentId);

        DB::transaction(function () use ($payment, $id) {
            $payment->delete();
            Purchase::findOrFail($id)->syncPayments();
        });

        return redirect()->route('purchases.payments', $id)->with('success', 'Payment deleted.');
    }
}
