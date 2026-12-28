<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** How much of one product is in one warehouse. */
class Stock extends Model
{
    protected $table = 'tbl_stocks';

    public $timestamps = false;

    protected $fillable = ['product_id', 'warehouse_id', 'quantity'];

    public function product()
    {
        return $this->belongsTo(Product::class, 'product_id');
    }

    public function warehouse()
    {
        return $this->belongsTo(Warehouse::class, 'warehouse_id');
    }
}
