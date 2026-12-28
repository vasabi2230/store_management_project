<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * php artisan stock:check          shows the products whose quantity is not the total of their warehouses
 * php artisan stock:check --fix    sets tbl_products.quantity = the total of the warehouses
 */
class StockCheck extends Command
{
    protected $signature = 'stock:check {--fix : make tbl_products.quantity equal to the total of the warehouses}';

    protected $description = 'Check that the quantity of every product equals the total stock of its warehouses';

    public function handle(): int
    {
        $rows = DB::table('tbl_products as p')
            ->leftJoin(DB::raw('(SELECT product_id, SUM(quantity) AS total FROM tbl_stocks GROUP BY product_id) s'), 's.product_id', '=', 'p.id')
            ->selectRaw('p.id, p.code, p.name, p.quantity as product_qty, COALESCE(s.total, 0) as warehouse_total')
            ->whereRaw('ABS(p.quantity - COALESCE(s.total, 0)) > 0.001')
            ->orderBy('p.id')
            ->get();

        if ($rows->isEmpty()) {
            $this->info('OK: every product quantity equals the total of its warehouses.');

            return self::SUCCESS;
        }

        $this->table(
            ['ID', 'Code', 'Name', 'Product quantity', 'Warehouses total'],
            $rows->map(fn ($r) => [$r->id, $r->code, $r->name, $r->product_qty, $r->warehouse_total])->all()
        );

        if ($this->option('fix')) {
            foreach ($rows as $r) {
                DB::table('tbl_products')->where('id', $r->id)->update(['quantity' => $r->warehouse_total]);
            }
            $this->info($rows->count().' product(s) fixed.');

            return self::SUCCESS;
        }

        $this->warn($rows->count().' product(s) differ. Products with a quantity but no warehouse stock were not placed by the migration (no warehouse existed).');
        $this->line('Run with --fix to set the product quantity to the warehouse total.');

        return self::FAILURE;
    }
}
