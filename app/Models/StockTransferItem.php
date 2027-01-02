<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** One product (and its quantity) of a stock transfer. */
class StockTransferItem extends Model
{
    protected $table = 'tbl_stock_transfer_items';

    public $timestamps = false;

    protected $fillable = ['transfer_id', 'product_id', 'quantity'];

    public function transfer()
    {
        return $this->belongsTo(StockTransfer::class, 'transfer_id');
    }

    public function product()
    {
        return $this->belongsTo(Product::class, 'product_id');
    }
}
