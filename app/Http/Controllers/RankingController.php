<?php

namespace App\Http\Controllers;

use App\Models\Item;
use App\Models\Category;
use App\Services\CacheService;
use Illuminate\Http\Request;

class RankingController extends Controller
{
    public function index(Request $request)
    {
        $period     = $request->input('period', 'week'); // week, month, all
        $categoryId = $request->input('category_id');

        $cacheKey = "ranking_{$period}_{$categoryId}";

        // Redis キャッシュ（5分 TTL、失敗時はDBキャッシュ→直クエリにフォールバック）
        $itemIds = CacheService::remember($cacheKey, 300, function () use ($period, $categoryId) {
            $query = Item::available()
                ->withCount('favorites');

            if ($categoryId) {
                $query->where('category_id', $categoryId);
            }
            if ($period === 'week') {
                $query->where('created_at', '>=', now()->subWeek());
            } elseif ($period === 'month') {
                $query->where('created_at', '>=', now()->subMonth());
            }

            return $query
                ->orderBy('favorites_count', 'desc')
                ->orderByDesc(
                    \App\Models\ItemView::selectRaw('COUNT(*)')
                        ->whereColumn('item_id', 'items.id')
                        ->when($period !== 'all', function ($q) use ($period) {
                            $q->where('viewed_at', '>=', $period === 'week' ? now()->subWeek() : now()->subMonth());
                        })
                )
                ->limit(50)
                ->pluck('id')   // IDのみをキャッシュ（Eloquentオブジェクトは保存しない）
                ->all();
        });

        // IDから実データを取得（リレーションを含む）
        $items = Item::with(['user', 'category'])
            ->withCount('favorites')
            ->whereIn('id', $itemIds)
            ->get()
            ->sortBy(fn($item) => array_search($item->id, $itemIds))
            ->values();

        $categories = Category::orderBy('name')->get();

        return view('items.ranking', compact('items', 'categories', 'period', 'categoryId'));
    }
}
