<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // paid_amount, balance, sale_status and user_id are added by the later migrations
        Schema::create('tbl_sales', function (Blueprint $table) {
            $table->id();
            $table->string('reference_no', 50)->index();
            $table->unsignedBigInteger('branch_id')->nullable();
            $table->unsignedBigInteger('customer_id')->nullable()->index();
            $table->dateTime('date');
            $table->decimal('total', 15, 2)->default(0);
            $table->decimal('discount_percent', 8, 2)->default(0);
            $table->decimal('discount_dollar', 15, 2)->default(0);
            $table->decimal('shipping', 15, 2)->default(0);
            $table->text('note')->nullable();
            $table->decimal('grand_total', 15, 2)->default(0);
            $table->decimal('paid', 15, 2)->default(0);
            $table->string('payment_status', 20)->default('pending');
        });

        Schema::create('tbl_sale_items', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('sale_id')->index();
            $table->unsignedBigInteger('product_id')->index();
            $table->decimal('quantity', 15, 2);
            $table->decimal('unit_price', 15, 2);
            $table->decimal('subtotal', 15, 2);
        });

        // sale payments (model SalePayment)
        Schema::create('tbl_sales_payment', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id')->default(0);
            $table->dateTime('date');
            $table->string('reference_no', 50)->index();
            $table->string('transaction', 20)->default('sale');
            $table->unsignedBigInteger('transaction_id')->index();
            $table->decimal('discount', 15, 2)->default(0);
            $table->decimal('amount', 15, 2)->default(0);
            $table->text('note')->nullable();
            $table->string('paid_by', 50)->nullable();
        });

        // purchase payments (model PurchasePayment)
        Schema::create('tbl_payments', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id')->default(0);
            $table->dateTime('date');
            $table->string('reference_no', 50)->index();
            $table->string('transaction', 20)->default('purchase');
            $table->unsignedBigInteger('transaction_id')->index();
            $table->decimal('discount', 15, 2)->default(0);
            $table->decimal('amount', 15, 2)->default(0);
            $table->text('note')->nullable();
            $table->string('paid_by', 50)->nullable();
        });
    }

    public function down(): void
    {
        foreach (['tbl_payments', 'tbl_sales_payment', 'tbl_sale_items', 'tbl_sales'] as $t) {
            Schema::dropIfExists($t);
        }
    }
};
