<x-app-layout>
    @section('title', '取引詳細')
    <div class="max-w-3xl mx-auto">

        <!-- 注文ステータスバー -->
        @php
            $statuses = ['paid'=>'発送待ち','shipped'=>'発送済み','delivered'=>'受取評価待ち','completed'=>'取引完了'];
            $current  = $purchase->order_status ?? 'paid';
            $cancelled = $current === 'cancelled';
            $statusKeys = array_keys($statuses);
            $currentIdx = array_search($current, $statusKeys) ?: 0;
        @endphp

        @if($cancelled)
            <div class="bg-red-50 border border-red-200 rounded-xl p-5 mb-6 text-center">
                <p class="text-red-600 font-bold text-lg">この注文はキャンセルされました</p>
                @if($purchase->cancel_reason)
                    <p class="text-sm text-red-400 mt-1">理由: {{ $purchase->cancel_reason }}</p>
                @endif
            </div>
        @else
            <div class="bg-white rounded-xl p-5 shadow-sm mb-6">
                <div class="flex items-center justify-between relative">
                    <!-- ステップライン -->
                    <div class="absolute left-0 right-0 top-5 h-0.5 bg-gray-200 mx-8"></div>
                    <div class="absolute left-0 top-5 h-0.5 bg-red-400 mx-8 transition-all" style="width: calc({{ ($currentIdx / (count($statuses)-1)) * 100 }}% - 4rem + {{ $currentIdx === 0 ? 0 : 0 }}px)"></div>

                    @foreach($statuses as $key => $label)
                        @php $idx = array_search($key, $statusKeys); $done = $idx <= $currentIdx; @endphp
                        <div class="relative flex flex-col items-center z-10">
                            <div class="w-10 h-10 rounded-full flex items-center justify-center text-sm font-bold {{ $done ? 'bg-red-500 text-white' : 'bg-gray-200 text-gray-400' }}">
                                @if($done && $idx < $currentIdx)
                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                                @else
                                    {{ $idx + 1 }}
                                @endif
                            </div>
                            <p class="text-xs mt-1.5 {{ $done ? 'text-red-500 font-medium' : 'text-gray-400' }} whitespace-nowrap">{{ $label }}</p>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif

        <!-- 商品情報 -->
        <div class="bg-white rounded-xl p-6 shadow-sm mb-4">
            <div class="flex gap-4 items-center">
                <img src="{{ $purchase->item->mainImageUrl() }}" alt="{{ $purchase->item->name }}" class="w-20 h-20 object-cover rounded-lg flex-shrink-0 bg-gray-100">
                <div class="flex-1 min-w-0">
                    <a href="{{ route('items.show', $purchase->item) }}" class="font-semibold text-gray-900 hover:text-red-500 truncate block">{{ $purchase->item->name }}</a>
                    <p class="text-xl font-bold text-gray-900 mt-1">¥{{ number_format($purchase->item->price) }}</p>
                    <p class="text-sm text-gray-500 mt-1">
                        {{ $isBuyer ? '出品者: ' . $purchase->item->user->name : '購入者: ' . $purchase->user->name }}
                    </p>
                    @if($purchase->commission_amount > 0)
                        <p class="text-xs text-gray-400 mt-1">手数料{{ $purchase->commission_rate }}% (¥{{ number_format($purchase->commission_amount) }}) → 振込額 ¥{{ number_format($purchase->net_amount) }}</p>
                    @endif
                </div>
            </div>

            @if($purchase->tracking_number)
                <div class="mt-4 p-3 bg-blue-50 rounded-lg text-sm">
                    <p class="font-medium text-blue-700">追跡番号: {{ $purchase->tracking_number }}</p>
                    @if($purchase->shipping_carrier)
                        <p class="text-blue-500">配送業者: {{ $purchase->shipping_carrier }}</p>
                    @endif
                    @if($purchase->shipped_at)
                        <p class="text-blue-400 text-xs">発送日: {{ $purchase->shipped_at->format('Y年m月d日 H:i') }}</p>
                    @endif
                </div>
            @endif
        </div>

        <!-- 出品者アクション -->
        @if($isSeller && !$cancelled)
            @if($current === 'paid')
                <div class="bg-white rounded-xl p-5 shadow-sm mb-4" x-data="{}">
                    <h3 class="font-bold text-gray-900 mb-3">発送登録</h3>
                    <form action="{{ route('orders.ship', $purchase) }}" method="POST" class="space-y-3">
                        @csrf
                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label class="furima-label text-xs">追跡番号</label>
                                <input type="text" name="tracking_number" class="furima-input" placeholder="任意">
                            </div>
                            <div>
                                <label class="furima-label text-xs">配送業者</label>
                                <input type="text" name="shipping_carrier" class="furima-input" placeholder="ヤマト運輸 等">
                            </div>
                        </div>
                        <button type="submit" class="furima-btn-red w-full">発送完了を登録する</button>
                    </form>
                </div>
            @endif
        @endif

        <!-- 購入者アクション -->
        @if($isBuyer && !$cancelled)
            @if($current === 'shipped')
                <div class="bg-white rounded-xl p-5 shadow-sm mb-4">
                    <h3 class="font-bold text-gray-900 mb-2">商品を受け取りましたか？</h3>
                    <p class="text-sm text-gray-500 mb-3">
                        受取確認するとレビュー画面に進みます。<br>
                        <span class="text-orange-500 font-medium">レビュー投稿完了後に出品者への売上が確定します。</span>
                    </p>
                    <form action="{{ route('orders.receive', $purchase) }}" method="POST">
                        @csrf
                        <button type="submit" class="furima-btn-red w-full"
                            onclick="return confirm('受取確認してレビュー画面へ進みますか？')">
                            受取確認 → レビューを書く
                        </button>
                    </form>
                </div>
            @elseif($current === 'delivered')
                <div class="bg-yellow-50 border border-yellow-200 rounded-xl p-5 shadow-sm mb-4">
                    <div class="flex items-start gap-3">
                        <svg class="w-5 h-5 text-yellow-500 mt-0.5 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                        </svg>
                        <div class="flex-1">
                            <h3 class="font-bold text-yellow-800 mb-1">レビューを投稿して取引を完了してください</h3>
                            <p class="text-sm text-yellow-700">レビュー投稿が完了すると出品者への売上が確定します。</p>
                            <a href="{{ route('reviews.create', $purchase) }}"
                               class="inline-block mt-3 bg-yellow-500 hover:bg-yellow-600 text-white font-bold py-2 px-6 rounded-full transition text-sm">
                                レビューを投稿する →
                            </a>
                        </div>
                    </div>
                </div>
            @endif
        @endif

        <!-- キャンセルボタン -->
        @if(!$cancelled && !in_array($current, ['completed', 'delivered']))
            <div class="bg-white rounded-xl p-5 shadow-sm mb-4" x-data="{ open: false }">
                <button @click="open = !open" class="text-sm text-red-500 hover:underline">注文をキャンセルする</button>
                <div x-show="open" x-cloak class="mt-3">
                    <form action="{{ route('orders.cancel', $purchase) }}" method="POST">
                        @csrf
                        <textarea name="cancel_reason" class="furima-input text-sm w-full mb-2" placeholder="キャンセル理由（任意）" rows="2"></textarea>
                        <button type="submit" class="text-sm bg-red-500 text-white px-4 py-2 rounded-lg hover:bg-red-600"
                            onclick="return confirm('本当にキャンセルしますか？')">キャンセル確定</button>
                    </form>
                </div>
            </div>
        @endif

        <!-- アクションリンク -->
        <div class="flex gap-3 mb-6">
            <a href="{{ route('messages.show', $purchase) }}" class="furima-btn-red text-center flex-1">取引メッセージ</a>
            @if($isBuyer && $current === 'completed' && !$purchase->review)
                <a href="{{ route('reviews.create', $purchase) }}" class="furima-btn-outline text-center flex-1">レビューする</a>
            @endif
        </div>

        <a href="{{ route('dashboard') }}" class="text-sm text-gray-400 hover:text-red-500 text-center block">← マイページに戻る</a>
    </div>
</x-app-layout>
