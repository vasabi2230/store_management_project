<?php

namespace App\Imports;

use App\Models\Product;
use App\Models\Warehouse;
use App\Services\StockService;
use Maatwebsite\Excel\Concerns\ToModel;
use Maatwebsite\Excel\Concerns\WithHeadingRow;

/**
 * Columns: code, name, cost_price, selling_price, quantity, description
 * Optional column: warehouse (the NAME or the ID of the warehouse that receives the quantity).
 * Without it the quantity goes to the first warehouse there is.
 */
class ProductsImport implements ToModel, WithHeadingRow
{
    public function model(array $row)
    {
        $name = $row['name'] ?? null;
        $code = $row['code'] ?? null;

        // 1. Skip empty rows missing name or code
        if (empty($name) || empty($code)) {
            return null;
        }

        // Skip if EITHER the name OR the code already exists
        if (Product::where('code', $code)->orWhere('name', $name)->exists()) {
            return null;
        }

        // the product itself (its quantity is filled by the stock below)
        $product = Product::create([
            'code' => $code,
            'name' => $name,
            'cost' => $row['cost_price'] ?? 0,
            'price' => $row['selling_price'] ?? 0,
            'quantity' => 0,
            'description' => $row['description'] ?? null,
        ]);

        // the imported quantity is real stock: it must sit in a warehouse
        $qty = (float) ($row['quantity'] ?? 0);
        if ($qty > 0) {
            $stock = app(StockService::class);
            $warehouseId = $this->warehouseFrom($row['warehouse'] ?? null) ?: $stock->defaultWarehouse(null);

            if ($warehouseId) {
                $stock->add($product->id, $warehouseId, $qty, 'opening', 'import', $product->id, 'Imported from Excel');
            }
        }

        // already saved above, so nothing is returned for the package to save again
        return null;
    }

    private function warehouseFrom($value): ?int
    {
        if ($value === null || $value === '') {
            return null;
        }

        $warehouse = is_numeric($value)
            ? Warehouse::find((int) $value)
            : Warehouse::whereRaw('LOWER(name) = ?', [mb_strtolower(trim((string) $value))])->first();

        return $warehouse?->id;
    }
}
