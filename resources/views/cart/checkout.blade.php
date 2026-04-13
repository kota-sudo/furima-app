<x-app-layout>
    <div class="max-w-2xl mx-auto">
        <h1 class="text-xl font-bold text-gray-900 mb-6">まとめ購入</h1>

        <div class="bg-white rounded-xl p-5 shadow-sm mb-4 space-y-3">
            @foreach($cartItems as $cartItem)
                <div class="flex items-center gap-3">
                    <img src="{{ $cartItem->item->mainImageUrl() }}" alt="{{ $cartItem->item->name }}"
                         class="w-12 h-12 object-cover rounded-lg flex-shrink-0">
                    <div class="flex-1 min-w-0">
                        <p class="text-sm font-medium text-gray-800 truncate">{{ $cartItem->item->name }}</p>
                        <p class="text-xs text-gray-500">{{ $cartItem->item->user->name }}</p>
                    </div>
                    <span class="text-sm font-bold text-gray-900 flex-shrink-0">{{ $cartItem->item->formattedPrice() }}</span>
                </div>
            @endforeach
            <div class="border-t pt-3 flex justify-between">
                <span class="font-bold text-gray-900">合計</span>
                <span class="text-xl font-bold text-red-500">¥{{ number_format($total) }}</span>
            </div>
        </div>

        <!-- クーポン入力 -->
        <div class="bg-white rounded-xl p-5 shadow-sm mb-4" x-data="couponApp({{ $total }})">
            <h2 class="font-semibold text-gray-900 mb-3">クーポンコード</h2>
            <div class="flex gap-2">
                <input x-model="code" type="text" placeholder="クーポンコードを入力"
                       class="furima-input flex-1 uppercase" maxlength="20">
                <button @click="applyCoupon" :disabled="loading"
                        class="bg-gray-700 hover:bg-gray-800 text-white px-4 py-2 rounded-lg text-sm disabled:opacity-50 transition">
                    適用
                </button>
            </div>
            <p x-text="message" :class="valid ? 'text-green-600' : 'text-red-500'" class="text-sm mt-2" x-show="message"></p>
            <div x-show="valid" class="mt-2 flex justify-between text-sm">
                <span class="text-green-700" x-text="couponName"></span>
                <span class="text-green-700 font-bold">-¥<span x-text="discount.toLocaleString()"></span></span>
            </div>
            <input type="hidden" name="coupon_id" :value="couponId">
        </div>

        <div class="bg-white rounded-xl p-4 shadow-sm mb-6 text-sm text-gray-500">
            <p>※ まとめ購入はカート内の商品を個別のStripe決済セッションで処理します。</p>
            <p>※ 商品ごとに出品者が異なる場合、送料が別途かかる場合があります。</p>
        </div>

        <div class="space-y-2">
            @foreach($cartItems as $cartItem)
                <a href="{{ route('purchases.checkout', $cartItem->item) }}"
                   class="bg-red-500 hover:bg-red-600 text-white rounded-xl py-3 px-5 flex items-center justify-between transition">
                    <span class="text-sm truncate">{{ $cartItem->item->name }} を購入</span>
                    <span class="font-bold flex-shrink-0 ml-3">{{ $cartItem->item->formattedPrice() }}</span>
                </a>
            @endforeach
        </div>
    </div>

    <script>
    function couponApp(price) {
        return {
            code: '', loading: false, valid: false,
            message: '', discount: 0, couponId: null, couponName: '',
            async applyCoupon() {
                if (!this.code.trim()) return;
                this.loading = true;
                this.message = '';
                try {
                    const res = await fetch('/coupons/validate', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                            'Accept': 'application/json',
                        },
                        body: JSON.stringify({ code: this.code, price }),
                    });
                    const data = await res.json();
                    if (data.valid) {
                        this.valid = true;
                        this.discount = data.discount;
                        this.couponId = data.coupon_id;
                        this.couponName = data.name + ' (' + data.label + ')';
                        this.message = 'クーポンを適用しました！';
                    } else {
                        this.valid = false;
                        this.message = data.message;
                    }
                } catch(e) {
                    this.message = 'エラーが発生しました';
                } finally {
                    this.loading = false;
                }
            }
        };
    }
    </script>
</x-app-layout>
