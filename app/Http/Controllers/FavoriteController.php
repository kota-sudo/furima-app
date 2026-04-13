<?php

namespace App\Http\Controllers;

use App\Models\Favorite;
use App\Models\Item;
use Illuminate\Support\Facades\Auth;

class FavoriteController extends Controller
{
    public function store(Item $item)
    {
        Favorite::firstOrCreate([
            'user_id' => Auth::id(),
            'item_id' => $item->id,
        ]);

        return back()->with('success', 'お気に入りに追加しました。');
    }

    public function destroy(Item $item)
    {
        Favorite::where('user_id', Auth::id())
            ->where('item_id', $item->id)
            ->delete();

        return back()->with('success', 'お気に入りを解除しました。');
    }
}
