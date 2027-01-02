<?php

namespace App\Services;

use App\Exceptions\InsufficientStockException;
use App\Models\Purchase;
use App\Models\Sale;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * ALL stock changes go through here, so the rules live in ONE place:
 *
 *   stock is kept per product AND per warehouse (tbl_stocks)
 *   a branch's stock = the stock of the warehouses of that branch
 *   tbl_products.quantity = the total of every warehouse (kept in sync, so the old reports still work)
 *   every change is written to tbl_stock_movements (history + memory of where goods came from)
 *
 * Call these inside a DB transaction: the stock rows are locked so two sellers
 * cannot sell the last piece at the same time.
 */
class StockService
{
    private const EPS = 0.0001;

    /** @var array<int, int|null> warehouse_id => branch_id */
    private array $branchCache = [];

    // ------------------------------------------------------------------
    // reading
    // ------------------------------------------------------------------

    /** Warehouses of a branch. The goods of a sale are taken from the first one, then the next one ... */
    public function warehouseIds(int $branchId): array
    {
        return DB::table('tbl_warehouses')->where('branch_id', $branchId)->orderBy('id')
            ->pluck('id')->map(fn ($id) => (int) $id)->all();
    }

    /** Where goods go when nobody says: first warehouse of the branch, else the first warehouse there is. */
    public function defaultWarehouse(?int $branchId): ?int
    {
        if ($branchId) {
            $first = $this->warehouseIds($branchId)[0] ?? null;
            if ($first) {
                return $first;
            }
        }

        $any = DB::table('tbl_warehouses')->orderBy('id')->value('id');

        return $any ? (int) $any : null;
    }

    public function branchOfWarehouse(int $warehouseId): ?int
    {
        if (! array_key_exists($warehouseId, $this->branchCache)) {
            $branch = DB::table('tbl_warehouses')->where('id', $warehouseId)->value('branch_id');
            $this->branchCache[$warehouseId] = $branch ? (int) $branch : null;
        }

        return $this->branchCache[$warehouseId];
    }

    /** How many pieces of a product a branch has (all its warehouses together). */
    public function available(int $productId, int $branchId): float
    {
        return (float) DB::table('tbl_stocks as s')
            ->join('tbl_warehouses as w', 'w.id', '=', 's.warehouse_id')
            ->where('s.product_id', $productId)
            ->where('w.branch_id', $branchId)
            ->sum('s.quantity');
    }

    /** How many pieces of a product ONE warehouse has. */
    public function availableInWarehouse(int $productId, int $warehouseId): float
    {
        return (float) DB::table('tbl_stocks')
            ->where('product_id', $productId)->where('warehouse_id', $warehouseId)
            ->sum('quantity');
    }

    /** [product_id => [warehouse_id => quantity]] (only warehouses that hold something) - used by the transfer form. */
    public function warehouseStockMap(?array $productIds = null): array
    {
        $query = DB::table('tbl_stocks')->where('quantity', '>', 0);

        if ($productIds !== null) {
            $query->whereIn('product_id', $productIds);
        }

        $map = [];
        foreach ($query->get(['product_id', 'warehouse_id', 'quantity']) as $row) {
            $map[(int) $row->product_id][(int) $row->warehouse_id] = (float) $row->quantity;
        }

        return $map;
    }

    /** [product_id => [branch_id => quantity]] - used by the sale and transfer forms. */
    public function branchStockMap(?array $productIds = null): array
    {
        $query = DB::table('tbl_stocks as s')
            ->join('tbl_warehouses as w', 'w.id', '=', 's.warehouse_id')
            ->whereNotNull('w.branch_id')
            ->groupBy('s.product_id', 'w.branch_id')
            ->selectRaw('s.product_id, w.branch_id, SUM(s.quantity) as qty');

        if ($productIds !== null) {
            $query->whereIn('s.product_id', $productIds);
        }

        $map = [];
        foreach ($query->get() as $row) {
            $map[(int) $row->product_id][(int) $row->branch_id] = (float) $row->qty;
        }

        return $map;
    }

    // ------------------------------------------------------------------
    // the rule that decides WHICH warehouse gives the goods
    // ------------------------------------------------------------------

    /**
     * Pure function (no database): how to take $qty from warehouses, used in the order given.
     *
     * @param  array<int, float>  $stocks  warehouse_id => quantity
     * @return array{plan: array<int, float>, short: float}  plan = warehouse_id => quantity to take
     */
    public static function plan(array $stocks, float $qty): array
    {
        $plan = [];
        $left = round($qty, 2);

        foreach ($stocks as $warehouseId => $have) {
            if ($left <= 0) {
                break;
            }

            $have = round((float) $have, 2);
            if ($have <= 0) {
                continue;
            }

            $take = min($have, $left);
            $plan[(int) $warehouseId] = $take;
            $left = round($left - $take, 2);
        }

        return ['plan' => $plan, 'short' => max($left, 0.0)];
    }

    // ------------------------------------------------------------------
    // changing stock
    // ------------------------------------------------------------------

    /**
     * Add (+) or remove (-) goods in ONE warehouse and write the history line.
     * A removal that would make the stock negative throws InsufficientStockException
     * (or, with $clamp, takes only what is there).
     */
    public function change(
        int $productId,
        int $warehouseId,
        float $qty,
        string $type,
        ?string $refType = null,
        ?int $refId = null,
        ?string $note = null,
        bool $clamp = false
    ): float {
        $qty = round($qty, 2);
        if (abs($qty) < self::EPS) {
            return 0.0;
        }

        DB::table('tbl_stocks')->insertOrIgnore(['product_id' => $productId, 'warehouse_id' => $warehouseId, 'quantity' => 0]);

        $row = DB::table('tbl_stocks')
            ->where('product_id', $productId)->where('warehouse_id', $warehouseId)
            ->lockForUpdate()->first();
        $have = (float) $row->quantity;

        if ($qty < 0 && $have + $qty < -self::EPS) {
            if (! $clamp) {
                throw new InsufficientStockException($productId, $this->branchOfWarehouse($warehouseId), abs($qty), $have, $warehouseId);
            }

            $qty = -$have;
            if (abs($qty) < self::EPS) {
                return 0.0;
            }
        }

        DB::table('tbl_stocks')->where('id', $row->id)->increment('quantity', $qty);

        DB::table('tbl_stock_movements')->insert([
            'product_id' => $productId,
            'warehouse_id' => $warehouseId,
            'branch_id' => $this->branchOfWarehouse($warehouseId),
            'quantity' => $qty,
            'type' => $type,
            'ref_type' => $refType,
            'ref_id' => $refId,
            'user_id' => Auth::id(),
            'note' => $note,
            'created_at' => now(),
        ]);

        $this->syncTotal($productId);

        return $qty;
    }

    /** tbl_products.quantity = the total of every warehouse. */
    public function syncTotal(int $productId): void
    {
        $total = (float) DB::table('tbl_stocks')->where('product_id', $productId)->sum('quantity');

        DB::table('tbl_products')->where('id', $productId)->update(['quantity' => $total]);
    }

    /** Goods arrive in a warehouse (purchase, transfer in ...). */
    public function add(int $productId, int $warehouseId, float $qty, string $type, ?string $refType = null, ?int $refId = null, ?string $note = null): void
    {
        $this->change($productId, $warehouseId, abs($qty), $type, $refType, $refId, $note);
    }

    /**
     * Goods leave a BRANCH (sale, transfer out): taken from its warehouses, first warehouse first.
     *
     * @return array<int, float>  warehouse_id => quantity that was taken
     *
     * @throws InsufficientStockException  when the whole branch does not have enough
     */
    public function take(int $productId, int $branchId, float $qty, string $type, ?string $refType = null, ?int $refId = null, ?string $note = null): array
    {
        $warehouses = $this->warehouseIds($branchId);

        $rows = $warehouses
            ? DB::table('tbl_stocks')->where('product_id', $productId)->whereIn('warehouse_id', $warehouses)
                ->lockForUpdate()->pluck('quantity', 'warehouse_id')
            : collect();

        $stocks = [];
        foreach ($warehouses as $warehouseId) {
            $stocks[$warehouseId] = (float) ($rows[$warehouseId] ?? 0);
        }

        $result = self::plan($stocks, $qty);

        if ($result['short'] > self::EPS) {
            throw new InsufficientStockException($productId, $branchId, $qty, array_sum($stocks));
        }

        foreach ($result['plan'] as $warehouseId => $take) {
            $this->change($productId, $warehouseId, -$take, $type, $refType, $refId, $note);
        }

        return $result['plan'];
    }

    /** Move goods from one branch to a warehouse of another branch (an approved transfer). */
    public function transfer(int $productId, int $fromBranchId, int $toWarehouseId, float $qty, int $transferId, ?string $note = null): array
    {
        $plan = $this->take($productId, $fromBranchId, $qty, 'transfer_out', 'transfer', $transferId, $note);
        $this->change($productId, $toWarehouseId, $qty, 'transfer_in', 'transfer', $transferId, $note);

        return $plan;
    }

    /** Move goods from one warehouse to another warehouse (an approved transfer INSIDE one branch). */
    public function moveBetweenWarehouses(int $productId, int $fromWarehouseId, int $toWarehouseId, float $qty, int $transferId, ?string $note = null): void
    {
        if ($fromWarehouseId === $toWarehouseId) {
            throw new \InvalidArgumentException('The source and the destination warehouse must be different.');
        }

        $this->change($productId, $fromWarehouseId, -abs($qty), 'transfer_out', 'transfer', $transferId, $note);
        $this->change($productId, $toWarehouseId, abs($qty), 'transfer_in', 'transfer', $transferId, $note);
    }

    // ------------------------------------------------------------------
    // undoing a document (edit / delete)
    // ------------------------------------------------------------------

    /**
     * Undo everything one document did to the stock.
     *
     * @return bool  false when the document has no history (it is older than this feature)
     */
    public function reverse(string $refType, int $refId, string $type, bool $clamp = false): bool
    {
        $rows = DB::table('tbl_stock_movements')
            ->where('ref_type', $refType)->where('ref_id', $refId)
            ->groupBy('product_id', 'warehouse_id')
            ->selectRaw('product_id, warehouse_id, SUM(quantity) as qty')
            ->get();

        foreach ($rows as $row) {
            if (abs((float) $row->qty) >= self::EPS) {
                $this->change((int) $row->product_id, (int) $row->warehouse_id, -(float) $row->qty, $type, $refType, $refId, null, $clamp);
            }
        }

        return $rows->isNotEmpty();
    }

    /** Net movement per product + warehouse of a sale AND its returns (negative = still out of the shop). */
    private function saleNet(int $saleId, ?int $productId = null)
    {
        $returnIds = DB::table('tbl_sale_returns')->where('sale_id', $saleId)->pluck('id')->all();

        $query = DB::table('tbl_stock_movements')
            ->where(function ($w) use ($saleId, $returnIds) {
                $w->where(fn ($x) => $x->where('ref_type', 'sale')->where('ref_id', $saleId));

                if ($returnIds) {
                    $w->orWhere(fn ($x) => $x->where('ref_type', 'sale_return')->whereIn('ref_id', $returnIds));
                }
            })
            ->groupBy('product_id', 'warehouse_id')
            ->selectRaw('product_id, warehouse_id, SUM(quantity) as qty');

        if ($productId) {
            $query->where('product_id', $productId);
        }

        return $query->get();
    }

    /** A sale is edited or deleted: everything that is still out of the shop goes back where it came from. */
    public function releaseSale(Sale $sale): void
    {
        $hasHistory = DB::table('tbl_stock_movements')->where('ref_type', 'sale')->where('ref_id', $sale->id)->exists();

        if ($hasHistory) {
            foreach ($this->saleNet($sale->id) as $row) {
                if ((float) $row->qty < -self::EPS) {
                    $this->change((int) $row->product_id, (int) $row->warehouse_id, -(float) $row->qty, 'sale_void', 'sale', $sale->id);
                }
            }

            return;
        }

        // an old sale (made before warehouse stock existed): put the goods back in the branch's first warehouse
        $warehouseId = $this->defaultWarehouse($sale->branch_id);
        if (! $warehouseId) {
            return;
        }

        $returned = DB::table('tbl_sale_return_items as ri')
            ->join('tbl_sale_returns as r', 'r.id', '=', 'ri.sale_return_id')
            ->where('r.sale_id', $sale->id)
            ->groupBy('ri.sale_item_id')
            ->selectRaw('ri.sale_item_id, SUM(ri.quantity) as qty')
            ->pluck('qty', 'sale_item_id');

        foreach ($sale->items as $item) {
            $back = (float) $item->quantity - (float) ($returned[$item->id] ?? 0);

            if ($back > self::EPS) {
                $this->change((int) $item->product_id, $warehouseId, $back, 'sale_void', 'sale', $sale->id, 'old sale');
            }
        }
    }

    /** A return: the goods go back into the warehouse(s) the sale took them from. */
    public function restoreReturned(Sale $sale, int $productId, float $qty, int $returnId): void
    {
        $remaining = round($qty, 2);

        foreach ($this->saleNet($sale->id, $productId)->sortBy('warehouse_id') as $row) {
            $out = -(float) $row->qty;
            if ($out <= self::EPS) {
                continue;
            }

            $put = min($remaining, $out);
            $this->change($productId, (int) $row->warehouse_id, $put, 'sale_return', 'sale_return', $returnId);
            $remaining = round($remaining - $put, 2);

            if ($remaining <= self::EPS) {
                return;
            }
        }

        if ($remaining > self::EPS) {
            $warehouseId = $this->defaultWarehouse($sale->branch_id);
            if (! $warehouseId) {
                throw new \RuntimeException('There is no warehouse to put the returned goods in. Add a warehouse to the branch first.');
            }

            $this->change($productId, $warehouseId, $remaining, 'sale_return', 'sale_return', $returnId);
        }
    }

    /** A return is deleted: the goods leave the warehouse again. */
    public function releaseReturn($saleReturn): void
    {
        if ($this->reverse('sale_return', $saleReturn->id, 'sale_return_void')) {
            return;
        }

        // an old return (made before warehouse stock existed)
        $warehouseId = $this->defaultWarehouse($saleReturn->branch_id);
        if (! $warehouseId) {
            return;
        }

        foreach ($saleReturn->items as $item) {
            $this->change((int) $item->product_id, $warehouseId, -(float) $item->quantity, 'sale_return_void', 'sale_return', $saleReturn->id, 'old return', true);
        }
    }

    /** A purchase is edited or deleted: the goods it brought leave the warehouse again. */
    public function releasePurchase(Purchase $purchase): void
    {
        if ($this->reverse('purchase', $purchase->id, 'purchase_void')) {
            return;
        }

        // an old purchase (made before warehouse stock existed)
        $warehouseId = $purchase->warehouse_id ?: $this->defaultWarehouse($purchase->branch_id);
        if (! $warehouseId) {
            return;
        }

        foreach ($purchase->items as $item) {
            $this->change((int) $item->product_id, (int) $warehouseId, -(float) $item->quantity, 'purchase_void', 'purchase', $purchase->id, 'old purchase', true);
        }
    }
}
