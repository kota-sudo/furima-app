<?php

namespace App\Http\Controllers;

use App\Models\CartItem;
use App\Models\Item;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class CartController extends Controller
{
    public function index()
    {
        $cartItems = Auth::user()->cartItems()
            ->with(['item.user', 'item.category'])
            ->get()
            ->filter(fn($c) => $c->item && !$c->item->is_sold && !$c->item->is_draft);

        $total = $cartItems->sum(fn($c) => $c->item->price);

        return view('cart.index', compact('cartItems', 'total'));
    }

    public function store(Item $item)
    {
        if ($item->is_sold || $item->is_draft) {
            return back()->with('error', 'この商品は購入できません');
        }
        if ($item->user_id === Auth::id()) {
            return back()->with('error', '自分の商品はカートに追加できません');
        }

        CartItem::firstOrCreate([
            'user_id' => Auth::id(),
            'item_id' => $item->id,
        ]);

        return back()->with('success', 'カートに追加しました');
    }

    public function destroy(Item $item)
    {
        CartItem::where('user_id', Auth::id())
            ->where('item_id', $item->id)
            ->delete();

        return back()->with('success', 'カートから削除しました');
    }

    /**
     * まとめ購入（同一出品者 or 複数）チェックアウト
     */
    public function checkout()
    {
        $cartItems = Auth::user()->cartItems()
            ->with('item')
            ->get()
            ->filter(fn($c) => $c->item && !$c->item->is_sold);

        if ($cartItems->isEmpty()) {
            return redirect()->route('cart.index')->with('error', 'カートが空です');
        }

        $total = $cartItems->sum(fn($c) => $c->item->price);

        return view('cart.checkout', compact('cartItems', 'total'));
    }
}
