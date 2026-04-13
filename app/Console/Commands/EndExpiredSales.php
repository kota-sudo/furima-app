<?php

namespace App\Console\Commands;

use App\Models\Item;
use Illuminate\Console\Command;

class EndExpiredSales extends Command
{
    protected $signature   = 'items:end-sales';
    protected $description = '期間が終了したセール商品のセール価格をクリアする';

    public function handle(): void
    {
        $count = Item::whereNotNull('sale_end_at')
            ->where('sale_end_at', '<=', now())
            ->whereNotNull('sale_price')
            ->update([
                'sale_price'    => null,
                'sale_start_at' => null,
                'sale_end_at'   => null,
            ]);

        $this->info("終了セール処理: {$count}件");
    }
}
