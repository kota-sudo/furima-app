<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('category_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->text('description');
            $table->unsignedInteger('price');
            $table->string('condition'); // 新品・未使用、目立った傷や汚れなし、やや傷や汚れあり、傷や汚れあり、全体的に状態が悪い
            $table->string('shipping_fee_burden'); // 送料込み・着払い
            $table->string('shipping_area')->nullable();
            $table->string('shipping_days')->nullable(); // 1〜2日、2〜3日、4〜7日
            $table->string('image_path')->nullable(); // メイン画像
            $table->boolean('is_sold')->default(false);
            $table->boolean('is_draft')->default(false);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('items');
    }
};
