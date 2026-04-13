<?php

namespace App\Http\Controllers;

use App\Http\Requests\CheckoutRequest;
use App\Models\Item;
use App\Models\Purchase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Stripe\Stripe;
use Stripe\Checkout\Session as StripeSession;

class PurchaseController extends Controller
{
    // 購入確認・住所入力画面
    public function checkout(Item $item)
    {
        $user = Auth::user();

        if ($item->user_id === $user->id) {
            return back()->with('error', '自分の商品は購入できません。');
        }
        if ($item->is_sold) {
            return back()->with('error', 'この商品はすでに売り切れです。');
        }
        if ($item->is_draft) {
            abort(404);
        }

        return view('purchases.checkout', compact('item'));
    }

    // Stripe Checkoutセッション作成 → Stripeにリダイレクト
    public function createSession(CheckoutRequest $request, Item $item)
    {
        $user = Auth::user();

        if ($item->user_id === $user->id || $item->is_sold || $item->is_draft) {
            return back()->with('error', 'この商品は購入できません。');
        }

        // 在庫チェック
        if (($item->stock_quantity ?? 1) <= ($item->sold_quantity ?? 0)) {
            return back()->with('error', 'この商品は在庫切れです。');
        }

        // pending購入レコード作成（Stripe成功後にpaidに更新）
        $purchase = Purchase::create([
            'user_id'        => $user->id,
            'item_id'        => $item->id,
            'payment_status' => 'pending',
            'recipient_name' => $request->validated()['recipient_name'],
            'postal_code'    => $request->validated()['postal_code'],
            'prefecture'     => $request->validated()['prefecture'],
            'address'        => $request->validated()['address'],
            'address2'       => $request->validated()['address2'] ?? null,
        ]);

        Stripe::setApiKey(config('services.stripe.secret'));

        $session = StripeSession::create([
            'payment_method_types' => ['card'],
            'line_items' => [[
                'price_data' => [
                    'currency'     => 'jpy',
                    'product_data' => ['name' => $item->name],
                    'unit_amount'  => $item->price,
                ],
                'quantity' => 1,
            ]],
            'mode'        => 'payment',
            'success_url' => route('stripe.success', ['purchase' => $purchase->id, 'session_id' => '{CHECKOUT_SESSION_ID}']),
            'cancel_url'  => route('stripe.cancel', ['purchase' => $purchase->id]),
            'metadata'    => ['purchase_id' => $purchase->id],
        ]);

        $purchase->update(['stripe_session_id' => $session->id]);

        return redirect($session->url, 303);
    }

    public function show(Purchase $purchase)
    {
        $user = Auth::user();
        $purchase->load(['item.user', 'messages.sender', 'review']);

        $isBuyer = $purchase->user_id === $user->id;
        $isSeller = $purchase->item->user_id === $user->id;

        if (!$isBuyer && !$isSeller) {
            abort(403);
        }

        return view('purchases.show', compact('purchase', 'isBuyer', 'isSeller'));
    }
}
