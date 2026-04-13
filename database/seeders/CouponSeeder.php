<?php

namespace Database\Seeders;

use App\Models\Coupon;
use Illuminate\Database\Seeder;

class CouponSeeder extends Seeder
{
    public function run(): void
    {
        $coupons = [
            [
                'code' => 'WELCOME500',
                'name' => '新規会員500円OFF',
                'discount_type' => 'fixed',
                'discount_value' => 500,
                'min_amount' => 1000,
                'max_uses' => 1000,
            ],
            [
                'code' => 'SUMMER10',
                'name' => 'サマーセール10%OFF',
                'discount_type' => 'percentage',
                'discount_value' => 10,
                'min_amount' => 3000,
                'max_uses' => null,
                'expires_at' => now()->addMonths(3),
            ],
            [
                'code' => 'FLASH1000',
                'name' => 'フラッシュセール1000円OFF',
                'discount_type' => 'fixed',
                'discount_value' => 1000,
                'min_amount' => 5000,
                'max_uses' => 100,
            ],
        ];

        foreach ($coupons as $data) {
            Coupon::firstOrCreate(['code' => $data['code']], $data);
        }
    }
}
