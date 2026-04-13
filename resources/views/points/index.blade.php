<x-app-layout>
    <div class="max-w-2xl mx-auto">
        <!-- 残高カード -->
        <div class="bg-gradient-to-r from-orange-400 to-red-500 rounded-2xl p-6 shadow mb-6 text-white">
            <p class="text-sm opacity-80 mb-1">現在のポイント残高</p>
            <p class="text-4xl font-bold">{{ number_format($balance) }} <span class="text-2xl">pt</span></p>
            <p class="text-xs opacity-70 mt-2">1pt = 1円として決済時にご利用いただけます</p>
        </div>

        <!-- 履歴 -->
        <div class="bg-white rounded-xl shadow-sm overflow-hidden">
            <div class="p-4 border-b border-gray-100">
                <h2 class="font-semibold text-gray-900">ポイント履歴</h2>
            </div>
            @if($points->isEmpty())
                <div class="p-8 text-center text-gray-400 text-sm">ポイント履歴はありません</div>
            @else
                <div class="divide-y divide-gray-50">
                    @foreach($points as $point)
                        <div class="p-4 flex items-center justify-between">
                            <div>
                                <p class="text-sm font-medium text-gray-800">{{ $point->reason }}</p>
                                <p class="text-xs text-gray-400">{{ $point->created_at->format('Y/m/d H:i') }}</p>
                            </div>
                            <span class="font-bold text-lg {{ $point->amount > 0 ? 'text-orange-500' : 'text-gray-500' }}">
                                {{ $point->amount > 0 ? '+' : '' }}{{ number_format($point->amount) }} pt
                            </span>
                        </div>
                    @endforeach
                </div>
                <div class="p-4">
                    {{ $points->links() }}
                </div>
            @endif
        </div>

        <!-- ポイント獲得方法 -->
        <div class="bg-white rounded-xl shadow-sm p-5 mt-4">
            <h3 class="font-semibold text-gray-900 mb-3">ポイントの獲得・利用について</h3>
            <ul class="text-sm text-gray-600 space-y-1.5">
                <li>✦ 商品を出品して売れると購入価格の<strong>3%</strong>がポイントで還元されます</li>
                <li>✦ 商品を購入すると購入価格の<strong>1%</strong>がポイントで還元されます</li>
                <li>✦ 貯まったポイントは次回の決済時に利用できます（1pt = 1円）</li>
                <li>✦ ポイントの有効期限は最終利用日から<strong>1年間</strong>です</li>
            </ul>
        </div>
    </div>
</x-app-layout>
