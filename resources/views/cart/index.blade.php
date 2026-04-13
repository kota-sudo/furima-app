<x-app-layout>
    <div class="max-w-3xl mx-auto">
        <div class="flex items-center justify-between mb-6">
            <h1 class="text-xl font-bold text-gray-900">カート</h1>
            <span class="text-sm text-gray-500">{{ $cartItems->count() }}件</span>
        </div>

        @if($cartItems->isEmpty())
            <x-empty-state message="カートに商品がありません">
                <a href="{{ route('items.index') }}" class="furima-btn-red inline-block w-auto px-8">商品を探す</a>
            </x-empty-state>
        @else
            <div class="space-y-3 mb-6">
                @foreach($cartItems as $cartItem)
                    <div class="bg-white rounded-xl p-4 shadow-sm flex items-center gap-4">
                        <a href="{{ route('items.show', $cartItem->item) }}">
                            <img src="{{ $cartItem->item->mainImageUrl() }}" alt="{{ $cartItem->item->name }}"
                                 class="w-16 h-16 object-cover rounded-lg flex-shrink-0">
                        </a>
                        <div class="flex-1 min-w-0">
                            <a href="{{ route('items.show', $cartItem->item) }}" class="font-medium text-gray-800 hover:text-red-500 truncate block">
                                {{ $cartItem->item->name }}
                            </a>
                            <p class="text-sm text-red-500 font-bold">{{ $cartItem->item->formattedPrice() }}</p>
                            <p class="text-xs text-gray-400">出品者: {{ $cartItem->item->user->name }}</p>
                        </div>
                        <div class="flex gap-2 flex-shrink-0">
                            <a href="{{ route('items.show', $cartItem->item) }}" class="text-sm text-red-500 border border-red-300 px-3 py-1.5 rounded-full hover:bg-red-50 transition">
                                購入する
                            </a>
                            <form method="POST" action="{{ route('cart.destroy', $cartItem->item) }}">
                                @csrf @method('DELETE')
                                <button type="submit" class="text-sm text-gray-400 border border-gray-200 px-3 py-1.5 rounded-full hover:bg-gray-50 transition">
                                    削除
                                </button>
                            </form>
                        </div>
                    </div>
                @endforeach
            </div>

            <!-- 合計 -->
            <div class="bg-white rounded-xl p-5 shadow-sm">
                <div class="flex justify-between items-center mb-4">
                    <span class="text-gray-600">小計（{{ $cartItems->count() }}点）</span>
                    <span class="text-lg font-bold text-gray-900">¥{{ number_format($total) }}</span>
                </div>
                <p class="text-xs text-gray-400 mb-4">※ カート内の商品は個別に購入手続きをしてください。同一出品者の商品はまとめ購入が可能です。</p>
                <a href="{{ route('cart.checkout') }}" class="furima-btn-red block text-center">まとめて購入手続きへ</a>
            </div>
        @endif
    </div>
</x-app-layout>
