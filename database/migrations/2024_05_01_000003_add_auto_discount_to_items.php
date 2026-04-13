<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::table('items', function (Blueprint $table) {
            $table->unsignedTinyInteger('auto_discount_days')->nullable()->after('sold_quantity')
                ->comment('出品からN日後に自動値下げ');
            $table->unsignedTinyInteger('auto_discount_percent')->nullable()->after('auto_discount_days')
                ->comment('自動値下げ率(%)');
            $table->boolean('auto_discounted')->default(false)->after('auto_discount_percent');
        });
    }
    public function down(): void {
        Schema::table('items', function (Blueprint $table) {
            $table->dropColumn(['auto_discount_days','auto_discount_percent','auto_discounted']);
        });
    }
};
