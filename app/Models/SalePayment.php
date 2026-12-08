<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * One row of tbl_sales_payment = one payment of a SALE.
 *
 *   transaction     = 'sale'
 *   transaction_id  = the sale id
 *   paid_by         = cash / bank / card ...
 */
class SalePayment extends Model
{
    protected $table = 'tbl_sales_payment';

    public $timestamps = false;

    protected $fillable = [
        'user_id',
        'date',
        'reference_no',
        'transaction',
        'transaction_id',
        'discount',
        'amount',
        'note',
        'paid_by',
    ];

    protected $casts = [
        'date' => 'datetime',
        'amount' => 'float',
    ];

    protected static function booted(): void
    {
        // this model only sees (and deletes) the SALE payments, never the purchase ones
        static::addGlobalScope('sale_only', function (Builder $query) {
            $query->where('transaction', 'sale');
        });

        static::creating(function (SalePayment $payment) {
            $payment->transaction = 'sale';
        });
    }

    public function sale()
    {
        return $this->belongsTo(Sale::class, 'transaction_id');
    }

    // next receipt number: RC-00010, RC-00011 ...
    public static function nextReferenceNo(): string
    {
        $max = static::withoutGlobalScopes()
            ->where('reference_no', 'ilike', 'RC-%')
            ->selectRaw("MAX(CAST(SUBSTRING(reference_no FROM '([0-9]+)$') AS INTEGER)) AS max_no")
            ->value('max_no');

        return 'RC-'.str_pad(((int) $max) + 1, 5, '0', STR_PAD_LEFT);
    }
}
