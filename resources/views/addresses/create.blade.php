<x-app-layout>
    <div class="max-w-lg mx-auto">
        <h1 class="text-2xl font-bold text-gray-900 mb-6">住所を追加</h1>

        <form action="{{ route('addresses.store') }}" method="POST" class="bg-white rounded-xl p-6 shadow-sm space-y-4">
            @csrf

            <div class="furima-form-group">
                <label class="furima-label" for="name">お名前 <span class="text-red-500">*</span></label>
                <input type="text" id="name" name="name" value="{{ old('name') }}" class="furima-input" required maxlength="100">
                @error('name')<p class="furima-error">{{ $message }}</p>@enderror
            </div>

            <div class="furima-form-group" x-data="postalLookup()">
                <label class="furima-label" for="postal_code">郵便番号 <span class="text-red-500">*</span></label>
                <div class="flex gap-2">
                    <input type="text" id="postal_code" name="postal_code" x-model="postal" value="{{ old('postal_code') }}" class="furima-input w-40" placeholder="1234567" required maxlength="8">
                    <button type="button" @click="lookup()" class="furima-btn-outline text-sm px-4">住所を検索</button>
                </div>
                @error('postal_code')<p class="furima-error">{{ $message }}</p>@enderror
            </div>

            <div class="furima-form-group">
                <label class="furima-label" for="prefecture">都道府県 <span class="text-red-500">*</span></label>
                <input type="text" id="prefecture" name="prefecture" value="{{ old('prefecture') }}" class="furima-input" required maxlength="20">
                @error('prefecture')<p class="furima-error">{{ $message }}</p>@enderror
            </div>

            <div class="furima-form-group">
                <label class="furima-label" for="city">市区町村 <span class="text-red-500">*</span></label>
                <input type="text" id="city" name="city" value="{{ old('city') }}" class="furima-input" required maxlength="100">
                @error('city')<p class="furima-error">{{ $message }}</p>@enderror
            </div>

            <div class="furima-form-group">
                <label class="furima-label" for="address1">番地 <span class="text-red-500">*</span></label>
                <input type="text" id="address1" name="address1" value="{{ old('address1') }}" class="furima-input" required maxlength="255">
                @error('address1')<p class="furima-error">{{ $message }}</p>@enderror
            </div>

            <div class="furima-form-group">
                <label class="furima-label" for="address2">建物名・部屋番号</label>
                <input type="text" id="address2" name="address2" value="{{ old('address2') }}" class="furima-input" maxlength="255">
            </div>

            <div class="furima-form-group">
                <label class="furima-label" for="phone">電話番号</label>
                <input type="tel" id="phone" name="phone" value="{{ old('phone') }}" class="furima-input" maxlength="20" placeholder="09012345678">
            </div>

            <div class="furima-form-group">
                <label class="flex items-center gap-2 cursor-pointer">
                    <input type="checkbox" name="is_default" value="1" {{ old('is_default') ? 'checked' : '' }} class="rounded text-red-500">
                    <span class="text-sm text-gray-700">デフォルトの住所に設定する</span>
                </label>
            </div>

            <div class="flex gap-3 pt-2">
                <button type="submit" class="furima-btn-red">保存する</button>
                <a href="{{ route('addresses.index') }}" class="furima-btn-outline">キャンセル</a>
            </div>
        </form>
    </div>

    <script>
    function postalLookup() {
        return {
            postal: '{{ old('postal_code') }}',
            async lookup() {
                const code = this.postal.replace(/[^0-9]/g, '');
                if (code.length !== 7) { showToast('warning', '7桁の郵便番号を入力してください'); return; }
                try {
                    const res = await fetch(`https://zipcloud.ibsnet.co.jp/api/search?zipcode=${code}`);
                    const data = await res.json();
                    if (data.results) {
                        const r = data.results[0];
                        document.getElementById('prefecture').value = r.address1;
                        document.getElementById('city').value = r.address2 + r.address3;
                        showToast('success', '住所を自動入力しました');
                    } else {
                        showToast('error', '住所が見つかりませんでした');
                    }
                } catch(e) {
                    showToast('error', '住所検索に失敗しました');
                }
            }
        };
    }
    </script>
</x-app-layout>
