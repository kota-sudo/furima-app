<x-app-layout>
    <div class="max-w-6xl mx-auto">
        <div class="flex items-center justify-between mb-6">
            <h1 class="text-2xl font-bold text-gray-900">商品比較</h1>
            @if($ordered->count() > 0)
                <form action="{{ route('compare.clear') }}" method="POST">
                    @csrf @method('DELETE')
                    <button type="submit" class="text-sm text-gray-400 hover:text-red-500 transition">
                        リストをクリア
                    </button>
                </form>
            @endif
        </div>

        @if($ordered->isEmpty())
            <div class="bg-white rounded-xl p-12 shadow-sm text-center text-gray-400">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-16 w-16 mx-auto mb-4 text-gray-200" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1" d="M9 17V7m0 10a2 2 0 01-2 2H5a2 2 0 01-2-2V7a2 2 0 012-2h2a2 2 0 012 2m0 10a2 2 0 002 2h2a2 2 0 002-2M9 7a2 2 0 012-2h2a2 2 0 012 2m0 10V7m0 10a2 2 0 002 2h2a2 2 0 002-2V7a2 2 0 00-2-2h-2a2 2 0 00-2 2" />
                </svg>
                <p class="text-lg font-medium mb-2">比較リストが空です</p>
                <p class="text-sm mb-6">商品詳細ページから「比較に追加」ボタンで追加できます（最大3件）</p>
                <a href="{{ route('items.index') }}" class="furima-btn-red inline-block w-auto px-8">商品を探す</a>
            </div>
        @else
            <!-- 比較テーブル -->
            <div class="bg-white rounded-xl shadow-sm overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full">
                        <thead>
                            <tr class="border-b border-gray-100">
                                <th class="p-4 text-left text-sm font-medium text-gray-500 w-32">項目</th>
                                @foreach($ordered as $item)
                                    <th class="p-4 text-center w-64">
                                        <div class="relative">
                                            <!-- 削除ボタン -->
                                            <form action="{{ route('compare.remove', $item) }}" method="POST" class="absolute -top-1 -right-1">
                                                @csrf @method('DELETE')
                                                <button type="submit" class="bg-gray-100 hover:bg-red-100 text-gray-400 hover:text-red-500 w-6 h-6 rounded-full flex items-center justify-center text-xs transition">×</button>
                                            </form>
                                            <!-- 商品画像 -->
                                            <a href="{{ route('items.show', $item) }}">
                                                @if($item->image_path)
                                                    <img src="{{ asset('storage/' . $item->image_path) }}" alt="{{ $item->name }}"
                                                        class="w-32 h-32 object-cover rounded-lg mx-auto mb-2">
                                                @else
                                                    <div class="w-32 h-32 bg-gray-100 rounded-lg mx-auto mb-2 flex items-center justify-center text-gray-300">
                                                        <svg xmlns="http://www.w3.org/2000/svg" class="h-12 w-12" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z" />
                                                        </svg>
                                                    </div>
                                                @endif
                                                <p class="text-sm font-medium text-gray-800 line-clamp-2 hover:text-red-500 transition">{{ $item->name }}</p>
                                            </a>
                                        </div>
                                    </th>
                                @endforeach
                                @for($i = $ordered->count(); $i < 3; $i++)
                                    <th class="p-4 text-center w-64">
                                        <div class="w-32 h-32 border-2 border-dashed border-gray-200 rounded-lg mx-auto mb-2 flex items-center justify-center text-gray-300">
                                            <span class="text-4xl">+</span>
                                        </div>
                                        <p class="text-xs text-gray-400">商品を追加</p>
                                    </th>
                                @endfor
                            </tr>
                        </thead>
                        <tbody>
                            @php
                                $rows = [
                                    ['label' => '価格',     'key' => 'formatted_price'],
                                    ['label' => 'カテゴリ', 'key' => 'category_name'],
                                    ['label' => '状態',     'key' => 'condition'],
                                    ['label' => '送料負担', 'key' => 'shipping_fee_burden'],
                                    ['label' => '発送日数', 'key' => 'shipping_days'],
                                    ['label' => '発送地域', 'key' => 'shipping_area'],
                                    ['label' => '出品者',   'key' => 'seller_name'],
                                    ['label' => '出品日',   'key' => 'created_at_human'],
                                    ['label' => 'お気に入り', 'key' => 'favorites_count'],
                                ];
                            @endphp
                            @foreach($rows as $row)
                                <tr class="border-b border-gray-50 hover:bg-gray-50 transition">
                                    <td class="p-4 text-sm font-medium text-gray-500">{{ $row['label'] }}</td>
                                    @foreach($ordered as $item)
                                        <td class="p-4 text-center text-sm text-gray-800">
                                            @switch($row['key'])
                                                @case('formatted_price')
                                                    <span class="font-bold text-lg text-gray-900">
                                                        {{ $item->formattedPrice() }}
                                                    </span>
                                                    @if($item->isOnSale())
                                                        <span class="block text-xs text-orange-500">SALE中</span>
                                                    @endif
                                                    @break
                                                @case('category_name')
                                                    {{ $item->category?->name ?? '—' }}
                                                    @break
                                                @case('seller_name')
                                                    <a href="{{ route('profile.user', $item->user) }}" class="text-red-500 hover:underline">
                                                        {{ $item->user->name }}
                                                    </a>
                                                    @break
                                                @case('created_at_human')
                                                    {{ $item->created_at->diffForHumans() }}
                                                    @break
                                                @case('favorites_count')
                                                    {{ $item->favorites()->count() }} ♥
                                                    @break
                                                @default
                                                    {{ $item->{$row['key']} ?? '—' }}
                                            @endswitch
                                        </td>
                                    @endforeach
                                    @for($i = $ordered->count(); $i < 3; $i++)
                                        <td class="p-4 text-center text-gray-200">—</td>
                                    @endfor
                                </tr>
                            @endforeach

                            <!-- 購入ボタン行 -->
                            <tr class="bg-gray-50">
                                <td class="p-4"></td>
                                @foreach($ordered as $item)
                                    <td class="p-4 text-center">
                                        @if($item->is_sold)
                                            <span class="inline-block text-sm text-gray-400 border border-gray-200 px-4 py-2 rounded-full">売り切れ</span>
                                        @else
                                            <a href="{{ route('items.show', $item) }}"
                                               class="inline-block bg-red-500 hover:bg-red-600 text-white font-bold text-sm px-6 py-2 rounded-full transition">
                                                詳細を見る
                                            </a>
                                        @endif
                                    </td>
                                @endforeach
                                @for($i = $ordered->count(); $i < 3; $i++)
                                    <td class="p-4"></td>
                                @endfor
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        @endif
    </div>
</x-app-layout>
