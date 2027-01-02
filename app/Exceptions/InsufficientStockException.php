<?php

namespace App\Exceptions;

use Illuminate\Support\Facades\DB;
use RuntimeException;

/** Thrown when a sale / transfer needs more goods than the branch (or warehouse) has. */
class InsufficientStockException extends RuntimeException
{
    public int $productId;

    public ?int $branchId;

    public float $wanted;

    public float $have;

    public string $productName;

    public string $branchName;

    /**
     * @param  int|null  $warehouseId  when the shortage is in ONE warehouse, the message names it
     */
    public function __construct(int $productId, ?int $branchId, float $wanted, float $have, ?int $warehouseId = null)
    {
        $this->productId = $productId;
        $this->branchId = $branchId;
        $this->wanted = $wanted;
        $this->have = $have;
        $this->productName = (string) (DB::table('tbl_products')->where('id', $productId)->value('name') ?? ('#'.$productId));
        $this->branchName = $branchId
            ? (string) (DB::table('tbl_branches')->where('id', $branchId)->value('name') ?? ('#'.$branchId))
            : 'this location';

        $where = $this->branchName;
        if ($warehouseId) {
            $warehouse = (string) (DB::table('tbl_warehouses')->where('id', $warehouseId)->value('name') ?? ('#'.$warehouseId));
            $where = 'warehouse "'.$warehouse.'" ('.$this->branchName.')';
        }

        parent::__construct(sprintf(
            'Not enough stock for "%s" in %s: %s needed but only %s available.',
            $this->productName,
            $where,
            self::fmt($wanted),
            self::fmt($have)
        ));
    }

    /** What the sale form shows in its red "request a transfer" box. */
    public function shortage(): array
    {
        return [
            'product_id' => $this->productId,
            'product' => $this->productName,
            'branch_id' => $this->branchId,
            'branch' => $this->branchName,
            'wanted' => $this->wanted,
            'have' => $this->have,
        ];
    }

    private static function fmt(float $n): string
    {
        return rtrim(rtrim(number_format($n, 2, '.', ''), '0'), '.') ?: '0';
    }
}
