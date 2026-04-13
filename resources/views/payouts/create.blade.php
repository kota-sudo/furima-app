<x-app-layout>
    @section('title', '振込申請')
    <div class="max-w-lg mx-auto">
        <h1 class="text-2xl font-bold text-gray-900 mb-2">振込申請</h1>
        <p class="text-sm text-gray-500 mb-6">振込可能残高: <strong class="text-red-500">¥{{ number_format($available) }}</strong></p>

        <form action="{{ route('payouts.store') }}" method="POST" class="bg-white rounded-xl p-6 shadow-sm space-y-4">
            @csrf

            <div class="furima-form-group">
                <label class="furima-label">申請金額 <span class="text-red-500">*</span></label>
                <div class="relative">
                    <span class="absolute left-4 top-1/2 -translate-y-1/2 text-gray-500">¥</span>
                    <input type="number" name="amount" value="{{ old('amount') }}" class="furima-input pl-8"
                        min="1000" max="{{ $available }}" required placeholder="1000〜{{ $available }}">
                </div>
                <p class="text-xs text-gray-400 mt-1">最低1,000円から申請できます</p>
                @error('amount')<p class="furima-error">{{ $message }}</p>@enderror
            </div>

            <hr class="border-gray-100">
            <p class="text-sm font-medium text-gray-700">振込先口座情報</p>

            <div class="furima-form-group">
                <label class="furima-label">銀行名 <span class="text-red-500">*</span></label>
                <input type="text" name="bank_name" value="{{ old('bank_name') }}" class="furima-input" placeholder="例: 三菱UFJ銀行" required>
                @error('bank_name')<p class="furima-error">{{ $message }}</p>@enderror
            </div>

            <div class="furima-form-group">
                <label class="furima-label">支店名 <span class="text-red-500">*</span></label>
                <input type="text" name="bank_branch" value="{{ old('bank_branch') }}" class="furima-input" placeholder="例: 渋谷支店" required>
                @error('bank_branch')<p class="furima-error">{{ $message }}</p>@enderror
            </div>

            <div class="furima-form-group">
                <label class="furima-label">口座種別 <span class="text-red-500">*</span></label>
                <div class="flex gap-4">
                    @foreach(['普通','当座'] as $type)
                        <label class="flex items-center gap-2 cursor-pointer">
                            <input type="radio" name="bank_account_type" value="{{ $type }}" {{ old('bank_account_type', '普通') === $type ? 'checked' : '' }} class="text-red-500">
                            <span class="text-sm">{{ $type }}</span>
                        </label>
                    @endforeach
                </div>
            </div>

            <div class="furima-form-group">
                <label class="furima-label">口座番号 <span class="text-red-500">*</span></label>
                <input type="text" name="bank_account_number" value="{{ old('bank_account_number') }}" class="furima-input" placeholder="1234567" required maxlength="20">
                @error('bank_account_number')<p class="furima-error">{{ $message }}</p>@enderror
            </div>

            <div class="furima-form-group">
                <label class="furima-label">口座名義（カタカナ） <span class="text-red-500">*</span></label>
                <input type="text" name="bank_account_name" value="{{ old('bank_account_name') }}" class="furima-input" placeholder="ヤマダ タロウ" required maxlength="100">
                @error('bank_account_name')<p class="furima-error">{{ $message }}</p>@enderror
            </div>

            <div class="bg-yellow-50 border border-yellow-200 rounded-lg p-3 text-xs text-yellow-800">
                <p>・申請後、管理者が審査します（通常1〜3営業日）</p>
                <p>・振込手数料は差し引かれません</p>
                <p>・審査中は当該金額を再申請できません</p>
            </div>

            <div class="flex gap-3 pt-2">
                <button type="submit" class="furima-btn-red">申請する</button>
                <a href="{{ route('payouts.index') }}" class="furima-btn-outline">キャンセル</a>
            </div>
        </form>
    </div>
</x-app-layout>
