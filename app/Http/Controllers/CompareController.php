<?php

namespace App\Http\Controllers;

use App\Models\Item;
use Illuminate\Http\Request;

class CompareController extends Controller
{
    private const MAX = 3;
    private const KEY = 'compare_items';

    public function index()
    {
        $ids   = session(self::KEY, []);
        $items = Item::with(['category', 'user'])->whereIn('id', $ids)->get()->keyBy('id');
        // 順序を session の順番通りに
        $ordered = collect($ids)->map(fn($id) => $items->get($id))->filter();

        return view('compare.index', compact('ordered'));
    }

    public function add(Request $request, Item $item)
    {
        $ids = session(self::KEY, []);

        if (!in_array($item->id, $ids)) {
            if (count($ids) >= self::MAX) {
                if ($request->wantsJson()) {
                    return response()->json(['error' => '比較できる商品は最大3件です。'], 422);
                }
                return back()->with('error', '比較できる商品は最大3件です。');
            }
            $ids[] = $item->id;
            session([self::KEY => $ids]);
        }

        if ($request->wantsJson()) {
            return response()->json(['count' => count($ids), 'message' => '比較リストに追加しました']);
        }
        return back()->with('success', '比較リストに追加しました');
    }

    public function remove(Item $item)
    {
        $ids = array_values(array_filter(session(self::KEY, []), fn($id) => $id !== $item->id));
        session([self::KEY => $ids]);
        return back()->with('success', '比較リストから削除しました');
    }

    public function clear()
    {
        session()->forget(self::KEY);
        return back()->with('success', '比較リストをクリアしました');
    }
}
