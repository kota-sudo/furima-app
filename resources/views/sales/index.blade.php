<x-app-layout>
    <div class="max-w-4xl mx-auto">
        <div class="flex items-center justify-between mb-6">
            <h1 class="text-xl font-bold text-gray-900">売上ダッシュボード</h1>
            <!-- 期間切替 -->
            <div class="flex gap-2">
                @foreach(['1m' => '1ヶ月', '3m' => '3ヶ月', '6m' => '6ヶ月', '1y' => '1年'] as $key => $label)
                    <a href="{{ route('sales.index', ['period' => $key]) }}"
                       class="text-sm px-3 py-1.5 rounded-full border transition
                              {{ $period === $key ? 'bg-red-500 text-white border-red-500' : 'border-gray-300 text-gray-600 hover:border-red-300' }}">
                        {{ $label }}
                    </a>
                @endforeach
            </div>
        </div>

        <!-- KPIカード -->
        <div class="grid grid-cols-2 md:grid-cols-3 gap-4 mb-6">
            <div class="bg-white rounded-xl p-5 shadow-sm text-center">
                <p class="text-xs text-gray-400 mb-1">総売上</p>
                <p class="text-2xl font-bold text-red-500">¥{{ number_format($stats['total_sales']) }}</p>
            </div>
            <div class="bg-white rounded-xl p-5 shadow-sm text-center">
                <p class="text-xs text-gray-400 mb-1">販売件数</p>
                <p class="text-2xl font-bold text-gray-800">{{ $stats['sold_count'] }} <span class="text-base font-normal">件</span></p>
            </div>
            <div class="bg-white rounded-xl p-5 shadow-sm text-center">
                <p class="text-xs text-gray-400 mb-1">平均販売価格</p>
                <p class="text-2xl font-bold text-gray-800">¥{{ number_format((int)$stats['avg_price']) }}</p>
            </div>
            <div class="bg-white rounded-xl p-5 shadow-sm text-center">
                <p class="text-xs text-gray-400 mb-1">出品中</p>
                <p class="text-2xl font-bold text-gray-800">{{ $stats['listing_count'] }} <span class="text-base font-normal">件</span></p>
            </div>
            <div class="bg-white rounded-xl p-5 shadow-sm text-center">
                <p class="text-xs text-gray-400 mb-1">累計いいね数</p>
                <p class="text-2xl font-bold text-gray-800">{{ number_format($stats['fav_total']) }}</p>
            </div>
            <div class="bg-white rounded-xl p-5 shadow-sm text-center">
                <p class="text-xs text-gray-400 mb-1">累計閲覧数</p>
                <p class="text-2xl font-bold text-gray-800">{{ number_format($stats['view_total']) }}</p>
            </div>
        </div>

        <!-- 月別売上グラフ（棒グラフ風） -->
        @if($monthlySales->isNotEmpty())
        <div class="bg-white rounded-xl p-5 shadow-sm mb-6">
            <h2 class="font-semibold text-gray-900 mb-4">月別売上推移</h2>
            @php $maxSale = $monthlySales->max('total') ?: 1; @endphp
            <div class="space-y-2">
                @foreach($monthlySales as $m)
                    <div class="flex items-center gap-3">
                        <span class="text-xs text-gray-500 w-14 flex-shrink-0">{{ $m->month }}</span>
                        <div class="flex-1 bg-gray-100 rounded-full h-6 overflow-hidden">
                            <div class="bg-red-400 h-full rounded-full flex items-center px-2"
                                 style="width: {{ max(2, $m->total / $maxSale * 100) }}%">
                                <span class="text-xs text-white font-medium whitespace-nowrap">¥{{ number_format($m->total) }}</span>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
        @endif

        <div class="grid md:grid-cols-2 gap-4 mb-6">
            <!-- カテゴリ別売上 -->
            @if($categorySales->isNotEmpty())
            <div class="bg-white rounded-xl p-5 shadow-sm">
                <h2 class="font-semibold text-gray-900 mb-4">カテゴリ別売上</h2>
                <div class="space-y-2">
                    @foreach($categorySales as $cat)
                        <div class="flex justify-between items-center text-sm">
                            <span class="text-gray-700 truncate">{{ $cat->category }}</span>
                            <div class="text-right flex-shrink-0 ml-2">
                                <span class="font-medium text-gray-900">¥{{ number_format($cat->total) }}</span>
                                <span class="text-xs text-gray-400 ml-1">({{ $cat->count }}件)</span>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
            @endif

            <!-- 最近の販売 -->
            @if($recentSold->isNotEmpty())
            <div class="bg-white rounded-xl p-5 shadow-sm">
                <h2 class="font-semibold text-gray-900 mb-4">最近の販売</h2>
                <div class="space-y-2">
                    @foreach($recentSold as $item)
                        <div class="flex items-center gap-3">
                            <img src="{{ $item->mainImageUrl() }}" alt="{{ $item->name }}"
                                 class="w-10 h-10 object-cover rounded-lg flex-shrink-0">
                            <div class="flex-1 min-w-0">
                                <p class="text-sm text-gray-800 truncate">{{ $item->name }}</p>
                                <p class="text-xs text-gray-400">{{ $item->updated_at->format('m/d') }}</p>
                            </div>
                            <span class="text-sm font-bold text-gray-900 flex-shrink-0">{{ $item->formattedPrice() }}</span>
                        </div>
                    @endforeach
                </div>
            </div>
            @endif
        </div>
    </div>
</x-app-layout>
