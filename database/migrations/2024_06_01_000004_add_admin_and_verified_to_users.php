<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->boolean('is_admin')->default(false)->after('profile_text');
            $table->boolean('is_verified_seller')->default(false)->after('is_admin');
            $table->timestamp('verified_at')->nullable()->after('is_verified_seller');
            $table->decimal('seller_balance', 10, 0)->default(0)->after('verified_at'); // 売上残高
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['is_admin','is_verified_seller','verified_at','seller_balance']);
        });
    }
};
