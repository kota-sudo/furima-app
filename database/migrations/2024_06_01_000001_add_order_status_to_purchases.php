<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('purchases', function (Blueprint $table) {
            $table->string('order_status')->default('paid')->after('payment_status');
            // paid → shipped → delivered → completed / cancelled
            $table->string('tracking_number')->nullable()->after('order_status');
            $table->string('shipping_carrier')->nullable()->after('tracking_number');
            $table->timestamp('shipped_at')->nullable()->after('shipping_carrier');
            $table->timestamp('delivered_at')->nullable()->after('shipped_at');
            $table->timestamp('completed_at')->nullable()->after('delivered_at');
            $table->timestamp('cancelled_at')->nullable()->after('completed_at');
            $table->text('cancel_reason')->nullable()->after('cancelled_at');
            // 手数料
            $table->unsignedTinyInteger('commission_rate')->default(10)->after('cancel_reason'); // 10%
            $table->unsignedInteger('commission_amount')->default(0)->after('commission_rate');
            $table->unsignedInteger('net_amount')->default(0)->after('commission_amount');
        });
    }

    public function down(): void
    {
        Schema::table('purchases', function (Blueprint $table) {
            $table->dropColumn([
                'order_status','tracking_number','shipping_carrier',
                'shipped_at','delivered_at','completed_at','cancelled_at','cancel_reason',
                'commission_rate','commission_amount','net_amount',
            ]);
        });
    }
};
