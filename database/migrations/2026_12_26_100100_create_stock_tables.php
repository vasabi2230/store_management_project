<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. how much of each product is in each warehouse
        Schema::create('tbl_stocks', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('product_id');
            $table->unsignedBigInteger('warehouse_id');
            $table->decimal('quantity', 15, 2)->default(0);

            $table->unique(['product_id', 'warehouse_id']);
            $table->index('warehouse_id');
        });

        // 2. every change of stock (purchase, sale, return, transfer ...) - the history, and the memory
        //    of WHICH warehouse a sale took its goods from, so an edit / return puts them back there
        Schema::create('tbl_stock_movements', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('product_id')->index();
            $table->unsignedBigInteger('warehouse_id')->index();
            $table->unsignedBigInteger('branch_id')->nullable()->index();
            $table->decimal('quantity', 15, 2);                 // + in, - out
            $table->string('type', 30);                         // purchase, sale, sale_return, transfer_in ...
            $table->string('ref_type', 30)->nullable();         // purchase, sale, sale_return, transfer
            $table->unsignedBigInteger('ref_id')->nullable();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->string('note')->nullable();
            $table->timestamp('created_at')->nullable();

            $table->index(['ref_type', 'ref_id']);
        });

        // 3. a request to move stock from one branch to another
        Schema::create('tbl_stock_transfers', function (Blueprint $table) {
            $table->id();
            $table->string('reference_no', 50)->unique();
            $table->unsignedBigInteger('product_id')->index();
            $table->decimal('quantity', 15, 2);
            $table->unsignedBigInteger('from_branch_id')->index();
            $table->unsignedBigInteger('to_branch_id')->index();
            $table->unsignedBigInteger('to_warehouse_id')->nullable();
            $table->string('status', 20)->default('pending');   // pending, completed, rejected, cancelled
            $table->unsignedBigInteger('requested_by')->nullable();
            $table->unsignedBigInteger('decided_by')->nullable();
            $table->text('note')->nullable();
            $table->text('decision_note')->nullable();
            $table->timestamp('decided_at')->nullable();
            $table->timestamps();
        });

        // safety net: the database itself refuses a negative stock (PostgreSQL)
        if (DB::getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE tbl_stocks ADD CONSTRAINT tbl_stocks_quantity_not_negative CHECK (quantity >= 0)');
        }

        $this->backfill();
    }

    /**
     * Until now a product had ONE quantity. Put that quantity into a warehouse:
     *   1. the warehouse saved on the product (warehouses_id)
     *   2. else the first warehouse of the product's branch
     *   3. else the first warehouse there is
     * Products that cannot be placed (no warehouse at all) are written to the log.
     */
    private function backfill(): void
    {
        $hasWarehouseCol = Schema::hasColumn('tbl_products', 'warehouses_id');
        $hasBranchCol = Schema::hasColumn('tbl_products', 'branch_id');

        $firstOverall = DB::table('tbl_warehouses')->orderBy('id')->value('id');
        $firstOfBranch = DB::table('tbl_warehouses')->whereNotNull('branch_id')->orderBy('id')->get()
            ->groupBy('branch_id')->map(fn ($g) => $g->first()->id);

        foreach (DB::table('tbl_products')->where('quantity', '>', 0)->orderBy('id')->get() as $p) {
            $warehouseId = $hasWarehouseCol ? ($p->warehouses_id ?? null) : null;

            if (! $warehouseId && $hasBranchCol && ! empty($p->branch_id)) {
                $warehouseId = $firstOfBranch[$p->branch_id] ?? null;
            }
            if (! $warehouseId) {
                $warehouseId = $firstOverall;
            }
            if (! $warehouseId) {
                Log::warning("stock backfill: product #{$p->id} ({$p->name}) has quantity {$p->quantity} but there is no warehouse to put it in.");
                continue;
            }

            DB::table('tbl_stocks')->insert([
                'product_id' => $p->id,
                'warehouse_id' => $warehouseId,
                'quantity' => $p->quantity,
            ]);

            DB::table('tbl_stock_movements')->insert([
                'product_id' => $p->id,
                'warehouse_id' => $warehouseId,
                'branch_id' => DB::table('tbl_warehouses')->where('id', $warehouseId)->value('branch_id'),
                'quantity' => $p->quantity,
                'type' => 'opening',
                'ref_type' => 'opening',
                'ref_id' => null,
                'user_id' => null,
                'note' => 'Opening stock (moved from the old product quantity)',
                'created_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('tbl_stock_transfers');
        Schema::dropIfExists('tbl_stock_movements');
        Schema::dropIfExists('tbl_stocks');
    }
};
