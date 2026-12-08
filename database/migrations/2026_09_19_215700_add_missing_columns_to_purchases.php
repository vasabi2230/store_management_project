<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tbl_purchases', function (Blueprint $table) {
            $table->string('reference_no', 50)->nullable()->index();
            $table->decimal('total', 15, 2)->default(0);
            $table->decimal('discount', 15, 2)->default(0);
            $table->decimal('shipping', 15, 2)->default(0);
            $table->decimal('grand_total', 15, 2)->default(0);
            $table->decimal('paid', 15, 2)->default(0);
            $table->decimal('balance', 15, 2)->default(0);
            $table->string('status', 20)->default('completed');
            $table->string('payment_status', 20)->default('pending');
            $table->text('note')->nullable();
        });

        Schema::table('tbl_purchase_items', function (Blueprint $table) {
            $table->decimal('unit_quantity', 15, 2)->default(0);
            $table->decimal('unit_cost', 15, 2)->default(0);
            $table->decimal('discount', 15, 2)->default(0);
        });
    }

    public function down(): void
    {
        Schema::table('tbl_purchase_items', function (Blueprint $table) {
            $table->dropColumn(['unit_quantity', 'unit_cost', 'discount']);
        });
        Schema::table('tbl_purchases', function (Blueprint $table) {
            $table->dropColumn(['reference_no', 'total', 'discount', 'shipping', 'grand_total', 'paid', 'balance', 'status', 'payment_status', 'note']);
        });
    }
};
