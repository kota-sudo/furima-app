<?php

namespace App\Console\Commands;

use App\Models\Item;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

class AutoDiscountItems extends Command
{
    protected $signature   = 'items:auto-discount';
    protected $description = '自動値下げ設定済み商品を対象期間後に割引する';

    public function handle(): int
    {
        $discounted = 0;

        Item::available()
            ->whereNotNull('auto_discount_days')
            ->whereNotNull('auto_discount_percent')
            ->where('auto_discounted', false)
            ->whereRaw('created_at <= DATE_SUB(NOW(), INTERVAL auto_discount_days DAY)')
            ->orderBy('id')
            ->chunk(100, function ($items) use (&$discounted) {
                foreach ($items as $item) {
                    $reduction  = (int) round($item->price * $item->auto_discount_percent / 100);
                    $newPrice   = max(300, $item->price - $reduction); // 最低300円
                    $item->update([
                        'price'          => $newPrice,
                        'auto_discounted' => true,
                    ]);

                    // お気に入りユーザーに通知（ItemObserver の updating が呼ばれる）
                    $discounted++;
                    Log::info("Auto-discounted item #{$item->id}: {$item->price} → {$newPrice}");
                }
            });

        $this->info("自動値下げ完了: {$discounted}件");
        return Command::SUCCESS;
    }
}
