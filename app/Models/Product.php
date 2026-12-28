<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Product extends Model
{
    use HasFactory;

    protected $table = 'tbl_products';

    // Disable automatic timestamps for legacy tbl_ schema
    public $timestamps = false;

    protected $fillable = [
        'name',
        'code',
        'category_id',
        'unit_id',
        'supplier_id',
        'price',
        'cost',
        'quantity',
        'description',
        'image',
        'created_at',
        'updated_at',
        'branch_id',
        'warehouses_id',
    ];

    public function category()
    {
        return $this->belongsTo(Category::class, 'category_id', 'id');
    }

    public function unit()
    {
        return $this->belongsTo(Unit::class, 'unit_id', 'id');
    }

    public function supplier()
    {
        return $this->belongsTo(Supplier::class, 'supplier_id');
    }

    /** The default branch / warehouse saved on the product. The real stock is in stocks(). */
    public function branch()
    {
        return $this->belongsTo(Branch::class, 'branch_id', 'id');
    }

    public function warehouses()
    {
        return $this->belongsTo(Warehouse::class, 'warehouses_id', 'id');
    }

    /** One row per warehouse that holds this product. */
    public function stocks()
    {
        return $this->hasMany(Stock::class, 'product_id');
    }
}
