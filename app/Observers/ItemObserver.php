<?php

namespace App\Observers;

use App\Models\Item;
use App\Models\Notification;

class ItemObserver
{
    /**
     * 価格変更時：いいねしているユーザー全員に値下げ通知
     */
    public function updating(Item $item): void
    {
        if (!$item->isDirty('price')) return;

        $oldPrice = $item->getOriginal('price');
        $newPrice = $item->price;

        if ($newPrice >= $oldPrice) return; // 値上げは通知しない

        $favers = $item->favorites()->with('user')->get();

        foreach ($favers as $fav) {
            if ($fav->user_id === $item->user_id) continue;

            Notification::create([
                'user_id' => $fav->user_id,
                'type'    => 'price_drop',
                'data'    => json_encode([
                    'item_id'   => $item->id,
                    'item_name' => $item->name,
                    'old_price' => $oldPrice,
                    'new_price' => $newPrice,
                    'url'       => route('items.show', $item),
                ]),
            ]);
        }
    }
}
