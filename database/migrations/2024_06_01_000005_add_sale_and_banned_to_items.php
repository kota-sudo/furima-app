<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('items', function (Blueprint $table) {
            $table->unsignedInteger('sale_price')->nullable()->after('price');
            $table->timestamp('sale_start_at')->nullable()->after('sale_price');
            $table->timestamp('sale_end_at')->nullable()->after('sale_start_at');
            $table->boolean('is_banned')->default(false)->after('is_draft'); // 管理者による非表示
        });
    }

    public function down(): void
    {
        Schema::table('items', function (Blueprint $table) {
            $table->dropColumn(['sale_price','sale_start_at','sale_end_at','is_banned']);
        });
    }
};
