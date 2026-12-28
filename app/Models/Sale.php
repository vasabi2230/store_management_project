<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Sale extends Model
{
    use HasFactory;

    protected $table = 'tbl_sales'; // Change to your actual table name if different

    public $timestamps = false; // Set to true if you use created_at/updated_at

    protected $fillable = [
        'reference_no',
        'branch_id',
        'customer_id',
        'date',
        'total',             // sum of the items before any discount
        'discount_percent',
        'discount_dollar',
        'shipping',
        'note',
        'grand_total',
        'paid_amount',
        'paid',
        'balance',
        'payment_status',
    ];

    // Branch Relationship
    public function branch()
    {
        return $this->belongsTo(Branch::class, 'branch_id');
    }

    // Who created the invoice
    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    // Customer Relationship
    public function customer()
    {
        return $this->belongsTo(Customer::class, 'customer_id');
    }

    // Items Relationship
    public function items()
    {
        return $this->hasMany(SaleItem::class, 'sale_id');
    }

    // Payment history (every payment is one row)
    public function payments()
    {
        // tbl_sales_payment: transaction_id = this sale's id
        return $this->hasMany(SalePayment::class, 'transaction_id');
    }

    public function returns()
    {
        return $this->hasMany(SaleReturn::class, 'sale_id');
    }

    /**
     * pending = nothing paid yet
     * partial = paid some of the grand total
     * paid    = paid the whole grand total
     */
    public static function statusFor(float $paid, float $grandTotal): string
    {
        $paid = round($paid, 2);
        $grandTotal = round($grandTotal, 2);

        if ($paid <= 0 && $grandTotal > 0) {
            return 'pending';
        }

        return $paid >= $grandTotal ? 'paid' : 'partial';
    }

    /**
     * Recalculate paid / balance / payment_status from the payment history.
     * Call it after a payment is added or deleted.
     */
    public function syncPayments(): void
    {
        $grandTotal = round((float) ($this->grand_total ?? 0), 2);
        $paid = round((float) $this->payments()->sum('amount'), 2);

        $this->update([
            'paid' => $paid,
            'paid_amount' => $paid,
            'balance' => round($grandTotal - $paid, 2),
            'payment_status' => self::statusFor($paid, $grandTotal),
        ]);
    }
}
