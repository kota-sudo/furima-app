<x-app-layout>
    <div class="max-w-lg mx-auto">
        <h1 class="text-2xl font-bold text-gray-900 mb-6">住所を編集</h1>

        <form action="{{ route('addresses.update', $address) }}" method="POST" class="bg-white rounded-xl p-6 shadow-sm space-y-4">
            @csrf @method('PATCH')

            <div class="furima-form-group">
                <label class="furima-label" for="name">お名前 <span class="text-red-500">*</span></label>
                <input type="text" id="name" name="name" value="{{ old('name', $address->name) }}" class="furima-input" required maxlength="100">
                @error('name')<p class="furima-error">{{ $message }}</p>@enderror
            </div>

            <div class="furima-form-group">
                <label class="furima-label" for="postal_code">郵便番号 <span class="text-red-500">*</span></label>
                <input type="text" id="postal_code" name="postal_code" value="{{ old('postal_code', $address->postal_code) }}" class="furima-input w-40" required maxlength="8">
                @error('postal_code')<p class="furima-error">{{ $message }}</p>@enderror
            </div>

            <div class="furima-form-group">
                <label class="furima-label" for="prefecture">都道府県 <span class="text-red-500">*</span></label>
                <input type="text" id="prefecture" name="prefecture" value="{{ old('prefecture', $address->prefecture) }}" class="furima-input" required maxlength="20">
                @error('prefecture')<p class="furima-error">{{ $message }}</p>@enderror
            </div>

            <div class="furima-form-group">
                <label class="furima-label" for="city">市区町村 <span class="text-red-500">*</span></label>
                <input type="text" id="city" name="city" value="{{ old('city', $address->city) }}" class="furima-input" required maxlength="100">
                @error('city')<p class="furima-error">{{ $message }}</p>@enderror
            </div>

            <div class="furima-form-group">
                <label class="furima-label" for="address1">番地 <span class="text-red-500">*</span></label>
                <input type="text" id="address1" name="address1" value="{{ old('address1', $address->address1) }}" class="furima-input" required maxlength="255">
                @error('address1')<p class="furima-error">{{ $message }}</p>@enderror
            </div>

            <div class="furima-form-group">
                <label class="furima-label" for="address2">建物名・部屋番号</label>
                <input type="text" id="address2" name="address2" value="{{ old('address2', $address->address2) }}" class="furima-input" maxlength="255">
            </div>

            <div class="furima-form-group">
                <label class="furima-label" for="phone">電話番号</label>
                <input type="tel" id="phone" name="phone" value="{{ old('phone', $address->phone) }}" class="furima-input" maxlength="20">
            </div>

            <div class="furima-form-group">
                <label class="flex items-center gap-2 cursor-pointer">
                    <input type="checkbox" name="is_default" value="1" {{ old('is_default', $address->is_default) ? 'checked' : '' }} class="rounded text-red-500">
                    <span class="text-sm text-gray-700">デフォルトの住所に設定する</span>
                </label>
            </div>

            <div class="flex gap-3 pt-2">
                <button type="submit" class="furima-btn-red">更新する</button>
                <a href="{{ route('addresses.index') }}" class="furima-btn-outline">キャンセル</a>
            </div>
        </form>
    </div>
</x-app-layout>
