<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('role', 20)->default('staff')->after('password');   // admin or staff
            $table->boolean('is_active')->default(true)->after('role');        // switched on / off by the admin
            $table->string('phone', 30)->nullable()->after('is_active');
            $table->string('avatar')->nullable()->after('phone');
            $table->json('permissions')->nullable()->after('avatar');          // ["sales.view", "sales.create" ...]
            $table->timestamp('last_login_at')->nullable()->after('permissions');
        });

        // the first user that already exists becomes the admin, so somebody can always manage the others
        $first = DB::table('users')->orderBy('id')->value('id');

        if ($first) {
            DB::table('users')->where('id', $first)->update(['role' => 'admin']);
        }
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['role', 'is_active', 'phone', 'avatar', 'permissions', 'last_login_at']);
        });
    }
};