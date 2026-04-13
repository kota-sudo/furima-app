<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('price_negotiations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('item_id')->constrained()->cascadeOnDelete();
            $table->foreignId('requester_id')->constrained('users')->cascadeOnDelete();
            $table->unsignedInteger('requested_price');
            $table->string('status')->default('pending'); // pending/accepted/rejected
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('price_negotiations');
    }
};
