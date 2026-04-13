<?php

use App\Models\Purchase;
use Illuminate\Support\Facades\Broadcast;

Broadcast::channel('App.Models.User.{id}', function ($user, $id) {
    return (int) $user->id === (int) $id;
});

// 取引メッセージチャンネル（購入者・出品者のみ）
Broadcast::channel('purchase.{purchaseId}', function ($user, int $purchaseId) {
    $purchase = Purchase::with('item')->find($purchaseId);
    if (!$purchase) return false;

    return $user->id === $purchase->user_id || $user->id === $purchase->item->user_id;
});
