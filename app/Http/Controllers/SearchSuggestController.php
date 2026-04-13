<?php

namespace App\Http\Controllers;

use App\Models\Item;
use App\Models\Tag;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class SearchSuggestController extends Controller
{
    public function suggest(Request $request)
    {
        $q = trim($request->input('q', ''));

        if (mb_strlen($q) < 1) {
            return response()->json([]);
        }

        $cacheKey = 'suggest_' . md5($q);

        $results = Cache::remember($cacheKey, 60, function () use ($q) {
            $items = Item::available()
                ->where('name', 'like', "{$q}%")
                ->select('name')
                ->distinct()
                ->orderByRaw('LENGTH(name)')
                ->limit(5)
                ->pluck('name');

            $tags = Tag::where('name', 'like', "{$q}%")
                ->withCount('items')
                ->orderByDesc('items_count')
                ->limit(3)
                ->get(['name', 'items_count']);

            return [
                'items' => $items->values()->all(),
                'tags'  => $tags->map(fn($t) => ['name' => $t->name, 'count' => $t->items_count])->values()->all(),
            ];
        });

        return response()->json($results);
    }

    public function priceStats(Request $request)
    {
        $categoryId = $request->input('category_id');
        $excludeId  = $request->input('exclude_id');

        if (!$categoryId) {
            return response()->json(null);
        }

        $cacheKey = "price_stats_{$categoryId}";

        $stats = Cache::remember($cacheKey, 600, function () use ($categoryId, $excludeId) {
            $query = Item::available()->where('category_id', $categoryId);
            if ($excludeId) $query->where('id', '!=', $excludeId);

            $result = $query->selectRaw('MIN(price) as min, MAX(price) as max, ROUND(AVG(price)) as avg, COUNT(*) as count')
                ->first();

            return $result && $result->count > 0
                ? ['min' => (int)$result->min, 'max' => (int)$result->max, 'avg' => (int)$result->avg, 'count' => (int)$result->count]
                : null;
        });

        return response()->json($stats);
    }
}
