<?php

namespace App\Http\Controllers;

use App\Models\Item;
use App\Models\Notification;
use App\Models\PriceNegotiation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class PriceNegotiationController extends Controller
{
    public function store(Request $request, Item $item)
    {
        $request->validate([
            'requested_price' => ['required', 'integer', 'min:1', 'max:' . ($item->price - 1)],
        ], [
            'requested_price.max' => '現在の価格より低い金額を入力してください。',
        ]);

        if ($item->user_id === Auth::id()) {
            return back()->with('error', '自分の商品に値下げ交渉はできません。');
        }
        if ($item->is_sold) {
            return back()->with('error', 'この商品はすでに売り切れです。');
        }

        // 既存の pending 交渉がある場合は更新
        $negotiation = PriceNegotiation::updateOrCreate(
            ['item_id' => $item->id, 'requester_id' => Auth::id(), 'status' => 'pending'],
            ['requested_price' => $request->integer('requested_price')]
        );

        // 出品者に通知
        Notification::create([
            'user_id' => $item->user_id,
            'type'    => 'price_negotiation',
            'data'    => [
                'item_id'          => $item->id,
                'item_name'        => $item->name,
                'requester_name'   => Auth::user()->name,
                'requested_price'  => $request->integer('requested_price'),
                'negotiation_id'   => $negotiation->id,
            ],
        ]);

        return back()->with('success', '値下げ交渉を申請しました。出品者の返答をお待ちください。');
    }

    public function accept(PriceNegotiation $negotiation)
    {
        $this->authorizeOwner($negotiation);

        if (!$negotiation->isPending()) {
            return back()->with('error', 'この交渉はすでに処理済みです。');
        }

        // 商品価格を更新
        $negotiation->item->update(['price' => $negotiation->requested_price]);
        $negotiation->update(['status' => 'accepted']);

        // 交渉者に通知
        Notification::create([
            'user_id' => $negotiation->requester_id,
            'type'    => 'negotiation_accepted',
            'data'    => [
                'item_id'          => $negotiation->item_id,
                'item_name'        => $negotiation->item->name,
                'accepted_price'   => $negotiation->requested_price,
            ],
        ]);

        return back()->with('success', '値下げ交渉を承認しました。商品価格が更新されました。');
    }

    public function reject(PriceNegotiation $negotiation)
    {
        $this->authorizeOwner($negotiation);

        if (!$negotiation->isPending()) {
            return back()->with('error', 'この交渉はすでに処理済みです。');
        }

        $negotiation->update(['status' => 'rejected']);

        Notification::create([
            'user_id' => $negotiation->requester_id,
            'type'    => 'negotiation_rejected',
            'data'    => [
                'item_id'   => $negotiation->item_id,
                'item_name' => $negotiation->item->name,
            ],
        ]);

        return back()->with('success', '値下げ交渉を断りました。');
    }

    private function authorizeOwner(PriceNegotiation $negotiation): void
    {
        if (Auth::id() !== $negotiation->item->user_id) abort(403);
    }
}
