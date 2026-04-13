<?php

namespace App\Http\Controllers;

use App\Models\Item;
use App\Models\Purchase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Stripe\Stripe;
use Stripe\Webhook;
use Stripe\Exception\SignatureVerificationException;

class StripeController extends Controller
{
    // Stripe決済成功 → セッションを検証して購入確定
    public function success(Request $request)
    {
        $purchase = Purchase::findOrFail($request->query('purchase'));

        // 自分の購入のみアクセス可
        if ($purchase->user_id !== Auth::id()) {
            abort(403);
        }

        // まだpendingならStripe APIで確認
        if ($purchase->payment_status === 'pending') {
            Stripe::setApiKey(config('services.stripe.secret'));
            $sessionId = $request->query('session_id');

            try {
                $session = \Stripe\Checkout\Session::retrieve($sessionId);

                if ($session->payment_status === 'paid') {
                    $price      = $purchase->item->price;
                    $commRate   = 10; // 10%
                    $commAmount = (int) round($price * $commRate / 100);
                    $purchase->update([
                        'payment_status'        => 'paid',
                        'order_status'          => 'paid',
                        'stripe_payment_intent' => $session->payment_intent,
                        'commission_rate'       => $commRate,
                        'commission_amount'     => $commAmount,
                        'net_amount'            => $price - $commAmount,
                    ]);
                    $purchase->item->update(['is_sold' => true]);
                    $this->grantPoints($purchase);
                }
            } catch (\Exception $e) {
                Log::error('Stripe session retrieve failed: ' . $e->getMessage());
            }
        }

        return redirect()->route('purchases.show', $purchase)
            ->with('success', '購入が完了しました！ありがとうございます。');
    }

    // キャンセル → pending購入レコードを削除
    public function cancel(Request $request)
    {
        $purchase = Purchase::findOrFail($request->query('purchase'));

        if ($purchase->user_id === Auth::id() && $purchase->payment_status === 'pending') {
            $purchase->delete();
        }

        return redirect()->route('items.show', $purchase->item_id)
            ->with('error', '決済をキャンセルしました。');
    }

    // Stripe Webhook（バックグラウンド確認用・冪等処理）
    public function webhook(Request $request)
    {
        $payload = $request->getContent();
        $sigHeader = $request->header('Stripe-Signature');
        $secret = config('services.stripe.webhook_secret');

        try {
            $event = Webhook::constructEvent($payload, $sigHeader, $secret);
        } catch (SignatureVerificationException $e) {
            return response('Webhook signature verification failed', 400);
        }

        if ($event->type === 'checkout.session.completed') {
            $session = $event->data->object;
            $purchaseId = $session->metadata->purchase_id ?? null;

            if ($purchaseId) {
                $purchase = Purchase::find($purchaseId);
                if ($purchase && $purchase->payment_status === 'pending') {
                    $price      = $purchase->item->price;
                    $commRate   = 10;
                    $commAmount = (int) round($price * $commRate / 100);
                    $purchase->update([
                        'payment_status'        => 'paid',
                        'order_status'          => 'paid',
                        'stripe_payment_intent' => $session->payment_intent,
                        'commission_rate'       => $commRate,
                        'commission_amount'     => $commAmount,
                        'net_amount'            => $price - $commAmount,
                    ]);
                    $purchase->item->update(['is_sold' => true]);
                    $this->grantPoints($purchase);
                }
            }
        }

        return response('OK', 200);
    }

    /**
     * 購入完了時にポイント付与（購入者1%・出品者3%）
     */
    private function grantPoints(Purchase $purchase): void
    {
        $purchase->load(['user', 'item.user']);
        $price = $purchase->item->price;

        // 購入者：1%
        $purchase->user->addPoints(
            (int) floor($price * 0.01),
            '購入ポイント還元（' . $purchase->item->name . '）',
            $purchase
        );

        // 出品者：3%
        $purchase->item->user->addPoints(
            (int) floor($price * 0.03),
            '売上ポイント還元（' . $purchase->item->name . '）',
            $purchase
        );
    }
}
