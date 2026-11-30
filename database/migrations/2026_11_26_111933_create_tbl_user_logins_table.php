<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // one row per login: this is where the "active time" of the staff report comes from
        Schema::create('tbl_user_logins', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id')->index();
            $table->dateTime('login_at');
            $table->dateTime('last_seen_at');
            $table->dateTime('logout_at')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->string('user_agent', 255)->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tbl_user_logins');
    }
};