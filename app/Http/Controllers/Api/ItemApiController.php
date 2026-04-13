<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Item;
use Illuminate\Http\Request;

class ItemApiController extends Controller
{
    public function index(Request $request)
    {
        $items = Item::available()
            ->with(['user:id,name', 'category:id,name'])
            ->withCount('favorites')
            ->search($request->input('keyword'))
            ->filterCategory($request->input('category_id'))
            ->filterTag($request->input('tag'))
            ->priceRange(
                $request->integer('price_min') ?: null,
                $request->integer('price_max') ?: null
            )
            ->sorted($request->input('sort'))
            ->paginate(20);

        return response()->json([
            'data' => $items->items(),
            'meta' => [
                'current_page' => $items->currentPage(),
                'last_page'    => $items->lastPage(),
                'total'        => $items->total(),
            ],
        ]);
    }

    public function show(Item $item)
    {
        if ($item->is_draft) abort(404);

        $item->load(['user:id,name,profile_image', 'category:id,name', 'images', 'tags:id,name']);
        $item->loadCount(['favorites', 'views']);

        return response()->json($item->append(['mainImageUrl', 'formattedPrice']));
    }

    public function favorite(Request $request, Item $item)
    {
        $user = $request->user();
        if (!$item->favorites()->where('user_id', $user->id)->exists()) {
            $item->favorites()->create(['user_id' => $user->id]);
        }
        return response()->json(['favorites_count' => $item->favorites()->count()]);
    }

    public function unfavorite(Request $request, Item $item)
    {
        $item->favorites()->where('user_id', $request->user()->id)->delete();
        return response()->json(['favorites_count' => $item->favorites()->count()]);
    }
}
