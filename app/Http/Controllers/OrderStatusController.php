<?php

namespace App\Http\Controllers;

use App\Models\Purchase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class OrderStatusController extends Controller
{
    // 発送登録（出品者）
    public function ship(Request $request, Purchase $purchase)
    {
        $this->authorizeSeller($purchase);

        $data = $request->validate([
            'tracking_number'  => 'nullable|string|max:100',
            'shipping_carrier' => 'nullable|string|max:50',
        ]);

        $purchase->update(array_merge($data, [
            'order_status' => 'shipped',
            'shipped_at'   => now(),
        ]));

        // 購入者に通知
        $this->notify($purchase->user, $purchase, 'order_status', '商品が発送されました');

        return back()->with('success', '発送登録しました。');
    }

    // 受取確認（購入者）→ 受取評価待ちに遷移してレビューページへ
    public function receive(Purchase $purchase)
    {
        $this->authorizeBuyer($purchase);

        if ($purchase->order_status !== 'shipped') {
            return back()->with('error', '発送済みの注文のみ受取確認できます。');
        }

        $purchase->update([
            'order_status' => 'delivered',
            'delivered_at' => now(),
        ]);

        // 出品者に通知
        $this->notify($purchase->item->user, $purchase, 'order_status', '購入者が商品を受け取りました。レビューを待っています');

        // レビューページへリダイレクト（受取評価を促す）
        return redirect()->route('reviews.create', $purchase)
            ->with('success', '受取確認しました。取引を完了するにはレビューを投稿してください。');
    }

    // 取引完了（後方互換・管理者用。通常は ReviewController.store() で完了）
    public function complete(Purchase $purchase)
    {
        $this->authorizeBuyer($purchase);

        if (!in_array($purchase->order_status, ['delivered', 'shipped'])) {
            return back()->with('error', 'まだ完了できません。');
        }

        if ($purchase->order_status === 'completed') {
            return back()->with('error', 'すでに完了しています。');
        }

        $purchase->update([
            'order_status' => 'completed',
            'completed_at' => now(),
        ]);

        $purchase->item->user->increment('seller_balance', $purchase->net_amount ?? 0);
        $this->notify($purchase->item->user, $purchase, 'order_status', '取引が完了しました。売上が確定しました');

        return back()->with('success', '取引を完了しました。');
    }

    // キャンセル（どちらも可、完了前のみ）
    public function cancel(Request $request, Purchase $purchase)
    {
        $user = Auth::user();
        if ($purchase->user_id !== $user->id && $purchase->item->user_id !== $user->id) {
            abort(403);
        }
        if (in_array($purchase->order_status, ['completed', 'cancelled'])) {
            return back()->with('error', 'この注文はキャンセルできません。');
        }

        $purchase->update([
            'order_status' => 'cancelled',
            'cancelled_at' => now(),
            'cancel_reason'=> $request->input('cancel_reason'),
        ]);

        // ⑪ 商品を再出品状態に戻す（在庫カウントも正しく復元）
        $item = $purchase->item;
        $item->update([
            'is_sold'        => false,
            // sold_quantity が 0 を下回らないよう保護
            'sold_quantity'  => max(0, ($item->sold_quantity ?? 0) - 1),
            // stock_quantity を 1 戻す（元々 sold_quantity 分だけ減らされているため）
            'stock_quantity' => ($item->stock_quantity ?? 0) + 1,
        ]);

        return back()->with('success', '注文をキャンセルしました。');
    }

    private function authorizeSeller(Purchase $purchase): void
    {
        if ($purchase->item->user_id !== Auth::id()) abort(403);
    }

    private function authorizeBuyer(Purchase $purchase): void
    {
        if ($purchase->user_id !== Auth::id()) abort(403);
    }

    private function notify($user, Purchase $purchase, string $type, string $message): void
    {
        if (\App\Models\NotificationSetting::allowsInApp($user, $type)) {
            $user->notifications()->create([
                'type' => $type,
                'data' => json_encode([
                    'purchase_id' => $purchase->id,
                    'item_name'   => $purchase->item->name,
                    'message'     => $message,
                ]),
            ]);
        }
    }
}
