<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. the products of a transfer: ONE ROW PER PRODUCT
        if (! Schema::hasTable('tbl_stock_transfer_items')) {
            Schema::create('tbl_stock_transfer_items', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('transfer_id')->index();
                $table->unsignedBigInteger('product_id')->index();
                $table->decimal('quantity', 15, 2);

                $table->unique(['transfer_id', 'product_id']);
            });
        }

        // 2. the transfer itself: internal flag + the chosen source warehouse (internal transfers only)
        Schema::table('tbl_stock_transfers', function (Blueprint $table) {
            if (! Schema::hasColumn('tbl_stock_transfers', 'is_internal')) {
                $table->boolean('is_internal')->default(false)->after('to_warehouse_id');
            }
            if (! Schema::hasColumn('tbl_stock_transfers', 'from_warehouse_id')) {
                $table->unsignedBigInteger('from_warehouse_id')->nullable()->after('from_branch_id');
            }
        });

        // 3. product + quantity now live in the items table, so the old columns are not required any more
        Schema::table('tbl_stock_transfers', function (Blueprint $table) {
            $table->unsignedBigInteger('product_id')->nullable()->change();
            $table->decimal('quantity', 15, 2)->nullable()->change();
        });

        // 4. the requests that already exist become transfers with ONE item
        $old = DB::table('tbl_stock_transfers')->whereNotNull('product_id')->get(['id', 'product_id', 'quantity']);
        foreach ($old as $row) {
            $exists = DB::table('tbl_stock_transfer_items')->where('transfer_id', $row->id)->where('product_id', $row->product_id)->exists();
            if (! $exists) {
                DB::table('tbl_stock_transfer_items')->insert([
                    'transfer_id' => $row->id,
                    'product_id' => $row->product_id,
                    'quantity' => $row->quantity,
                ]);
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('tbl_stock_transfer_items');

        Schema::table('tbl_stock_transfers', function (Blueprint $table) {
            if (Schema::hasColumn('tbl_stock_transfers', 'is_internal')) {
                $table->dropColumn('is_internal');
            }
            if (Schema::hasColumn('tbl_stock_transfers', 'from_warehouse_id')) {
                $table->dropColumn('from_warehouse_id');
            }
        });
    }
};
