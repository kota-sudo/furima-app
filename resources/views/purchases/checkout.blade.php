<x-app-layout>
    <div class="max-w-2xl mx-auto">
        <h1 class="text-2xl font-bold text-gray-900 mb-6">購入手続き</h1>

        <!-- 商品サマリー -->
        <div class="bg-white rounded-xl p-5 shadow-sm mb-6 flex gap-4 items-center">
            <img src="{{ $item->mainImageUrl() }}" alt="{{ $item->name }}"
                 class="w-20 h-20 object-cover rounded-lg flex-shrink-0">
            <div class="flex-1 min-w-0">
                <p class="font-semibold text-gray-900 truncate">{{ $item->name }}</p>
                <p class="text-sm text-gray-500">{{ $item->condition }}</p>
                <p class="text-sm text-gray-500">{{ $item->shipping_fee_burden }}</p>
            </div>
            <p class="text-xl font-bold text-gray-900 flex-shrink-0">{{ $item->formattedPrice() }}</p>
        </div>

        <!-- 住所入力フォーム -->
        <form action="{{ route('purchases.session', $item) }}" method="POST"
              class="bg-white rounded-xl p-6 shadow-sm space-y-5">
            @csrf

            <h2 class="furima-section-title">お届け先情報</h2>

            <div class="furima-form-group">
                <label class="furima-label" for="recipient_name">お名前（受取人）<span class="text-red-500">*</span></label>
                <input type="text" id="recipient_name" name="recipient_name"
                    value="{{ old('recipient_name', auth()->user()->name) }}"
                    class="furima-input" required maxlength="100">
                @error('recipient_name')<p class="furima-error">{{ $message }}</p>@enderror
            </div>

            <div class="furima-form-group">
                <label class="furima-label" for="postal_code">郵便番号<span class="text-red-500">*</span></label>
                <div class="flex gap-2">
                    <input type="text" id="postal_code" name="postal_code"
                        value="{{ old('postal_code') }}"
                        class="furima-input w-40" placeholder="123-4567" required maxlength="8">
                    <button type="button" id="zip-lookup"
                        class="text-sm text-red-500 border border-red-300 px-3 py-2 rounded-lg hover:bg-red-50 transition whitespace-nowrap">
                        住所を自動入力
                    </button>
                </div>
                @error('postal_code')<p class="furima-error">{{ $message }}</p>@enderror
            </div>

            <div class="furima-form-group">
                <label class="furima-label" for="prefecture">都道府県<span class="text-red-500">*</span></label>
                <select id="prefecture" name="prefecture" class="furima-select w-40" required>
                    <option value="">選択</option>
                    @foreach(['北海道','青森県','岩手県','宮城県','秋田県','山形県','福島県','茨城県','栃木県','群馬県','埼玉県','千葉県','東京都','神奈川県','新潟県','富山県','石川県','福井県','山梨県','長野県','岐阜県','静岡県','愛知県','三重県','滋賀県','京都府','大阪府','兵庫県','奈良県','和歌山県','鳥取県','島根県','岡山県','広島県','山口県','徳島県','香川県','愛媛県','高知県','福岡県','佐賀県','長崎県','熊本県','大分県','宮崎県','鹿児島県','沖縄県'] as $pref)
                        <option value="{{ $pref }}" {{ old('prefecture') === $pref ? 'selected' : '' }}>{{ $pref }}</option>
                    @endforeach
                </select>
                @error('prefecture')<p class="furima-error">{{ $message }}</p>@enderror
            </div>

            <div class="furima-form-group">
                <label class="furima-label" for="address">市区町村・番地<span class="text-red-500">*</span></label>
                <input type="text" id="address" name="address"
                    value="{{ old('address') }}"
                    class="furima-input" required maxlength="200" placeholder="例：渋谷区渋谷1-1-1">
                @error('address')<p class="furima-error">{{ $message }}</p>@enderror
            </div>

            <div class="furima-form-group">
                <label class="furima-label" for="address2">建物名・部屋番号（任意）</label>
                <input type="text" id="address2" name="address2"
                    value="{{ old('address2') }}"
                    class="furima-input" maxlength="200" placeholder="例：○○マンション101号室">
            </div>

            <!-- 合計 -->
            <div class="bg-gray-50 rounded-xl p-4">
                <div class="flex justify-between items-center text-sm text-gray-600 mb-1">
                    <span>商品代金</span>
                    <span>{{ $item->formattedPrice() }}</span>
                </div>
                <div class="flex justify-between items-center text-sm text-gray-600 mb-3">
                    <span>送料</span>
                    <span>{{ $item->shipping_fee_burden === '送料込み（出品者負担）' ? '無料' : '別途' }}</span>
                </div>
                <div class="flex justify-between items-center font-bold text-lg border-t border-gray-200 pt-3">
                    <span>合計</span>
                    <span class="text-red-500">{{ $item->formattedPrice() }}</span>
                </div>
            </div>

            <button type="submit" class="furima-btn-red">
                クレジットカードで支払う →
            </button>
            <p class="text-xs text-gray-400 text-center">Stripe による安全な決済。カード情報はサーバーに保存されません。</p>
        </form>
    </div>

    <script>
    // 郵便番号から住所自動入力（zipcloud API）
    document.getElementById('zip-lookup')?.addEventListener('click', function () {
        const zip = document.getElementById('postal_code').value.replace(/-/g, '');
        if (zip.length !== 7) { alert('正しい郵便番号を入力してください（7桁）'); return; }

        fetch(`https://zipcloud.ibsnet.co.jp/api/search?zipcode=${zip}`)
            .then(r => r.json())
            .then(data => {
                if (data.results) {
                    const r = data.results[0];
                    document.getElementById('prefecture').value = r.address1;
                    document.getElementById('address').value = r.address2 + r.address3;
                } else {
                    alert('住所が見つかりませんでした');
                }
            });
    });
    </script>
</x-app-layout>
