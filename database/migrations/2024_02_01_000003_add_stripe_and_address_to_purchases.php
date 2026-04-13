<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('purchases', function (Blueprint $table) {
            $table->string('stripe_session_id')->nullable()->after('item_id');
            $table->string('stripe_payment_intent')->nullable()->after('stripe_session_id');
            $table->string('payment_status')->default('pending')->after('stripe_payment_intent'); // pending, paid, cancelled
            $table->string('recipient_name')->nullable()->after('payment_status');
            $table->string('postal_code', 10)->nullable()->after('recipient_name');
            $table->string('prefecture')->nullable()->after('postal_code');
            $table->string('address')->nullable()->after('prefecture');
            $table->string('address2')->nullable()->after('address');
        });
    }

    public function down(): void
    {
        Schema::table('purchases', function (Blueprint $table) {
            $table->dropColumn([
                'stripe_session_id', 'stripe_payment_intent', 'payment_status',
                'recipient_name', 'postal_code', 'prefecture', 'address', 'address2',
            ]);
        });
    }
};
