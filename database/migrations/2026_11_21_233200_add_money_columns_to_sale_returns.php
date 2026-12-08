<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // SaleReturnController::store() writes these three columns
        Schema::table('tbl_sale_returns', function (Blueprint $table) {
            $table->decimal('subtotal', 15, 2)->default(0);
            $table->decimal('discount', 15, 2)->default(0);
            $table->decimal('refund_amount', 15, 2)->default(0);
        });
    }

    public function down(): void
    {
        Schema::table('tbl_sale_returns', function (Blueprint $table) {
            $table->dropColumn(['subtotal', 'discount', 'refund_amount']);
        });
    }
};
