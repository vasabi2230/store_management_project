<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // who made the sale (old sales stay empty)
        Schema::table('tbl_sales', function (Blueprint $table) {
            $table->unsignedBigInteger('user_id')->nullable()->after('branch_id')->index();
        });
    }

    public function down(): void
    {
        Schema::table('tbl_sales', function (Blueprint $table) {
            $table->dropColumn('user_id');
        });
    }
};