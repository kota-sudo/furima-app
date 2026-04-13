<x-app-layout>
    @section('title', 'ランキング')

    <div class="max-w-5xl mx-auto">
        <div class="flex items-center justify-between mb-6">
            <h1 class="text-2xl font-bold text-gray-900">人気ランキング</h1>
        </div>

        <!-- フィルター -->
        <form method="GET" class="bg-white rounded-xl p-4 shadow-sm mb-6 flex flex-wrap gap-3 items-center">
            <div class="flex rounded-lg overflow-hidden border border-gray-200">
                @foreach(['week' => '今週', 'month' => '今月', 'all' => '全期間'] as $val => $label)
                    <a href="{{ route('ranking.index', array_merge(request()->query(), ['period' => $val])) }}"
                       class="px-4 py-2 text-sm font-medium transition {{ $period === $val ? 'bg-red-500 text-white' : 'text-gray-600 hover:bg-gray-50' }}">
                        {{ $label }}
                    </a>
                @endforeach
            </div>

            <select name="category_id" onchange="this.form.submit()" class="furima-select text-sm">
                <option value="">全カテゴリ</option>
                @foreach($categories as $cat)
                    <option value="{{ $cat->id }}" {{ $categoryId == $cat->id ? 'selected' : '' }}>{{ $cat->name }}</option>
                @endforeach
            </select>
        </form>

        @if($items->isEmpty())
            <div class="bg-white rounded-xl p-12 text-center shadow-sm text-gray-500">
                該当期間の商品がありません
            </div>
        @else
            <!-- トップ3 -->
            @if($items->count() >= 3)
                <div class="grid grid-cols-3 gap-4 mb-6">
                    @foreach($items->take(3) as $i => $item)
                        <a href="{{ route('items.show', $item) }}" class="relative bg-white rounded-xl overflow-hidden shadow-sm hover:shadow-md transition group {{ $i === 0 ? 'ring-2 ring-yellow-400' : '' }}">
                            <div class="absolute top-3 left-3 z-10">
                                <span class="inline-flex items-center justify-center w-8 h-8 rounded-full font-bold text-white text-sm shadow
                                    {{ $i === 0 ? 'bg-yellow-400' : ($i === 1 ? 'bg-gray-400' : 'bg-orange-400') }}">
                                    {{ $i + 1 }}
                                </span>
                            </div>
                            <div class="aspect-square bg-gray-100 overflow-hidden">
                                <img src="{{ $item->mainImageUrl() }}" alt="{{ $item->name }}" class="w-full h-full object-cover group-hover:scale-105 transition duration-300">
                            </div>
                            <div class="p-3">
                                <p class="font-medium text-gray-900 text-sm truncate">{{ $item->name }}</p>
                                <p class="text-red-500 font-bold">{{ $item->formattedPrice() }}</p>
                                <p class="text-xs text-gray-400 mt-1">♥ {{ $item->favorites_count }}</p>
                            </div>
                        </a>
                    @endforeach
                </div>
            @endif

            <!-- 4位以下 -->
            <div class="bg-white rounded-xl shadow-sm overflow-hidden">
                @foreach($items->skip(3) as $i => $item)
                    <a href="{{ route('items.show', $item) }}" class="flex items-center gap-4 p-4 hover:bg-gray-50 transition {{ !$loop->last ? 'border-b border-gray-100' : '' }}">
                        <span class="text-lg font-bold text-gray-400 w-8 text-center">{{ $i + 4 }}</span>
                        <img src="{{ $item->mainImageUrl() }}" alt="{{ $item->name }}" class="w-14 h-14 rounded-lg object-cover bg-gray-100 shrink-0">
                        <div class="flex-1 min-w-0">
                            <p class="font-medium text-gray-900 truncate">{{ $item->name }}</p>
                            <p class="text-sm text-gray-500">{{ $item->category?->name }}</p>
                        </div>
                        <div class="text-right shrink-0">
                            <p class="text-red-500 font-bold">{{ $item->formattedPrice() }}</p>
                            <p class="text-xs text-gray-400">♥ {{ $item->favorites_count }}</p>
                        </div>
                    </a>
                @endforeach
            </div>
        @endif
    </div>
</x-app-layout>
