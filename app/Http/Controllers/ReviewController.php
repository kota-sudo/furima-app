<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreReviewRequest;
use App\Models\Purchase;
use App\Models\Review;
use Illuminate\Support\Facades\Auth;

class ReviewController extends Controller
{
    public function create(Purchase $purchase)
    {
        // 購入者のみレビュー投稿可
        if ($purchase->user_id !== Auth::id()) {
            abort(403);
        }

        // すでにレビュー済み
        if ($purchase->review) {
            return redirect()->route('purchases.show', $purchase)
                ->with('error', 'すでにレビューを投稿済みです。');
        }

        $purchase->load('item.user');

        return view('reviews.create', compact('purchase'));
    }

    public function store(StoreReviewRequest $request, Purchase $purchase)
    {
        // 購入者のみレビュー投稿可
        if ($purchase->user_id !== Auth::id()) {
            abort(403);
        }

        if ($purchase->review) {
            return redirect()->route('purchases.show', $purchase)
                ->with('error', 'すでにレビューを投稿済みです。');
        }

        Review::create([
            'purchase_id' => $purchase->id,
            'reviewer_id' => Auth::id(),
            'rating'      => $request->validated()['rating'],
            'body'        => $request->validated()['body'] ?? null,
        ]);

        // レビュー投稿 = 受取評価完了 → 取引完了・売上確定
        if (in_array($purchase->order_status, ['delivered', 'shipped'])) {
            $purchase->update([
                'order_status' => 'completed',
                'completed_at' => now(),
            ]);

            // 手数料控除後の金額を出品者残高へ
            $netAmount = $purchase->net_amount ?? (int) round($purchase->item->price * 0.9);
            $purchase->item->user->increment('seller_balance', $netAmount);

            // 出品者へ通知
            if (\App\Models\NotificationSetting::allowsInApp($purchase->item->user, 'order_status')) {
                $purchase->item->user->notifications()->create([
                    'type' => 'order_status',
                    'data' => json_encode([
                        'purchase_id' => $purchase->id,
                        'item_name'   => $purchase->item->name,
                        'message'     => '受取評価が完了しました。売上 ¥' . number_format($netAmount) . ' が確定しました',
                    ]),
                ]);
            }
        }

        return redirect()->route('purchases.show', $purchase)
            ->with('success', 'レビューを投稿しました。取引が完了し、売上が確定しました！');
    }
}
