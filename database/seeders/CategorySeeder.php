<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;

class CategorySeeder extends Seeder
{
    public function run(): void
    {
        $categories = [
            'レディース',
            'メンズ',
            '家電・スマホ・カメラ',
            '本・音楽・ゲーム',
            'インテリア・住まい',
            'コスメ・美容',
            'おもちゃ・ホビー',
            'スポーツ・レジャー',
        ];

        foreach ($categories as $name) {
            Category::firstOrCreate(['name' => $name]);
        }
    }
}
