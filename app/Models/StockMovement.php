<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** One line of the stock history (+ in, - out). */
class StockMovement extends Model
{
    protected $table = 'tbl_stock_movements';

    public $timestamps = false;

    protected $guarded = [];

    protected $casts = ['created_at' => 'datetime'];

    public function product()
    {
        return $this->belongsTo(Product::class, 'product_id');
    }

    public function warehouse()
    {
        return $this->belongsTo(Warehouse::class, 'warehouse_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
