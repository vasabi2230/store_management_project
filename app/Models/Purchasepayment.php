<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PurchasePayment extends Model
{
    protected $table = 'tbl_payments';

    // tbl_payments has no created_at / updated_at columns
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

    public function purchase()
    {
        return $this->belongsTo(Purchase::class, 'transaction_id');
    }

    /** Next receipt number: PP-00001, PP-00002, ... */
    public static function nextReferenceNo(): string
    {
        $next = (static::max('id') ?? 0) + 1;

        return 'PP-'.str_pad($next, 5, '0', STR_PAD_LEFT);
    }
}
