<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SaleReturn extends Model
{
    protected $table = 'tbl_sale_returns';

    protected $fillable = [
        'reference_no',
        'sale_id',
        'customer_id',
        'branch_id',
        'date',
        'subtotal',
        'discount',
        'total',
        'refund_amount',
        'note',
    ];

    protected $casts = [
        'date' => 'datetime',
    ];

    public function sale()
    {
        return $this->belongsTo(Sale::class, 'sale_id');
    }

    public function customer()
    {
        return $this->belongsTo(Customer::class, 'customer_id');
    }

    public function branch()
    {
        return $this->belongsTo(Branch::class, 'branch_id');
    }

    public function items()
    {
        return $this->hasMany(SaleReturnItem::class, 'sale_return_id');
    }
}
