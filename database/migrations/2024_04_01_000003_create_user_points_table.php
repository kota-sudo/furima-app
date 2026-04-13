<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create('user_points', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->integer('amount'); // 正=付与, 負=使用
            $table->string('reason');
            $table->nullableMorphs('reference');
            $table->timestamps();
            $table->index('user_id');
        });
        // purchasesにポイント利用額追加
        Schema::table('purchases', function (Blueprint $table) {
            $table->unsignedInteger('points_used')->default(0);
        });
    }
    public function down(): void {
        Schema::table('purchases', function (Blueprint $table) {
            $table->dropColumn('points_used');
        });
        Schema::dropIfExists('user_points');
    }
};
