<?php

namespace App\Http\Controllers;

use App\Models\Item;
use App\Models\Purchase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class SalesController extends Controller
{
    public function index(Request $request)
    {
        $user   = Auth::user();
        $period = $request->input('period', '3m'); // 1m, 3m, 6m, 1y

        $since = match($period) {
            '1m' => now()->subMonth(),
            '6m' => now()->subMonths(6),
            '1y' => now()->subYear(),
            default => now()->subMonths(3),
        };

        // 総売上
        $totalSales = Purchase::whereHas('item', fn($q) => $q->where('user_id', $user->id))
            ->where('payment_status', 'paid')
            ->where('created_at', '>=', $since)
            ->sum(DB::raw('(SELECT price FROM items WHERE items.id = purchases.item_id)'));

        // 月別売上グラフ用データ
        $monthlySales = Purchase::whereHas('item', fn($q) => $q->where('user_id', $user->id))
            ->where('payment_status', 'paid')
            ->where('created_at', '>=', $since)
            ->selectRaw('DATE_FORMAT(purchases.created_at, "%Y-%m") as month, SUM(items.price) as total')
            ->join('items', 'items.id', '=', 'purchases.item_id')
            ->groupBy('month')
            ->orderBy('month')
            ->get();

        // カテゴリ別売上
        $categorySales = Purchase::whereHas('item', fn($q) => $q->where('user_id', $user->id))
            ->where('payment_status', 'paid')
            ->where('purchases.created_at', '>=', $since)
            ->join('items', 'items.id', '=', 'purchases.item_id')
            ->join('categories', 'categories.id', '=', 'items.category_id')
            ->selectRaw('categories.name as category, COUNT(*) as count, SUM(items.price) as total')
            ->groupBy('categories.name')
            ->orderByDesc('total')
            ->get();

        // 最近売れた商品
        $recentSold = Item::where('user_id', $user->id)
            ->where('is_sold', true)
            ->with(['purchase', 'category'])
            ->latest()
            ->limit(10)
            ->get();

        // 統計サマリー
        $stats = [
            'total_sales'   => $totalSales,
            'sold_count'    => Purchase::whereHas('item', fn($q) => $q->where('user_id', $user->id))
                ->where('payment_status', 'paid')->where('created_at', '>=', $since)->count(),
            'avg_price'     => Item::where('user_id', $user->id)->where('is_sold', true)->avg('price') ?? 0,
            'listing_count' => Item::where('user_id', $user->id)->published()->where('is_sold', false)->count(),
            'fav_total'     => Item::where('user_id', $user->id)->withCount('favorites')->get()->sum('favorites_count'),
            'view_total'    => \App\Models\ItemView::whereHas('item', fn($q) => $q->where('user_id', $user->id))->count(),
        ];

        return view('sales.index', compact('stats', 'monthlySales', 'categorySales', 'recentSold', 'period'));
    }
}
