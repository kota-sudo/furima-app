<x-app-layout>
    <div class="max-w-lg mx-auto">
        <h1 class="text-xl font-bold text-gray-900 mb-6">2段階認証（2FA）設定</h1>

        @if($user->two_factor_enabled)
            <!-- 有効状態 -->
            <div class="bg-green-50 border border-green-200 rounded-xl p-5 mb-6">
                <div class="flex items-center gap-3">
                    <div class="w-8 h-8 bg-green-500 rounded-full flex items-center justify-center flex-shrink-0">
                        <svg class="w-4 h-4 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                        </svg>
                    </div>
                    <div>
                        <p class="font-semibold text-green-800">2段階認証が有効です</p>
                        <p class="text-sm text-green-600">アカウントのセキュリティが強化されています</p>
                    </div>
                </div>
            </div>

            <form method="POST" action="{{ route('two-factor.disable') }}">
                @csrf @method('DELETE')
                <div class="bg-white rounded-xl p-5 shadow-sm">
                    <h2 class="font-semibold text-gray-900 mb-3">2FAを無効にする</h2>
                    <div class="mb-4">
                        <label class="furima-label">現在のパスワード</label>
                        <input type="password" name="password" class="furima-input" required>
                        @error('password')<p class="text-red-500 text-xs mt-1">{{ $message }}</p>@enderror
                    </div>
                    <button type="submit" class="furima-btn-red" onclick="return confirm('2FAを無効にしますか？')">
                        2FAを無効にする
                    </button>
                </div>
            </form>

        @elseif($qrUrl)
            <!-- QRコード表示・確認 -->
            <div class="bg-white rounded-xl p-5 shadow-sm mb-4">
                <h2 class="font-semibold text-gray-900 mb-3">QRコードをスキャン</h2>
                <p class="text-sm text-gray-600 mb-4">Google AuthenticatorやAuthyなどの認証アプリでQRコードをスキャンしてください。</p>
                <div class="flex justify-center mb-4">
                    <img src="{{ $qrUrl }}" alt="2FA QR Code" class="w-48 h-48 border rounded-lg">
                </div>
                <div class="bg-gray-50 rounded-lg p-3 mb-4">
                    <p class="text-xs text-gray-500 mb-1">手動入力コード</p>
                    <p class="font-mono text-sm text-gray-800 break-all">{{ $user->two_factor_secret }}</p>
                </div>
            </div>

            <form method="POST" action="{{ route('two-factor.confirm') }}">
                @csrf
                <div class="bg-white rounded-xl p-5 shadow-sm">
                    <h2 class="font-semibold text-gray-900 mb-3">認証コードを確認</h2>
                    <div class="mb-4">
                        <label class="furima-label">認証アプリの6桁コード</label>
                        <input type="text" name="code" class="furima-input text-center text-2xl tracking-widest"
                               maxlength="6" pattern="[0-9]{6}" inputmode="numeric" autofocus required>
                        @error('code')<p class="text-red-500 text-xs mt-1">{{ $message }}</p>@enderror
                    </div>
                    <button type="submit" class="furima-btn-red">確認して2FAを有効にする</button>
                </div>
            </form>

        @else
            <!-- 未設定状態 -->
            <div class="bg-yellow-50 border border-yellow-200 rounded-xl p-5 mb-6">
                <p class="font-semibold text-yellow-800 mb-1">2段階認証は無効です</p>
                <p class="text-sm text-yellow-700">2FAを有効にするとアカウントのセキュリティが大幅に向上します。</p>
            </div>

            <div class="bg-white rounded-xl p-5 shadow-sm mb-4">
                <h2 class="font-semibold text-gray-900 mb-3">設定方法</h2>
                <ol class="text-sm text-gray-600 space-y-2 list-decimal list-inside">
                    <li>Google Authenticator / Authy などの認証アプリをインストール</li>
                    <li>「2FAを設定する」をタップしてQRコードを表示</li>
                    <li>アプリでQRコードをスキャン</li>
                    <li>アプリに表示される6桁コードを入力して確認</li>
                </ol>
            </div>

            <form method="POST" action="{{ route('two-factor.enable') }}">
                @csrf
                <button type="submit" class="furima-btn-red">2FAを設定する</button>
            </form>
        @endif

        <div class="mt-4">
            <a href="{{ route('profile.edit') }}" class="text-sm text-gray-500 hover:text-red-500">← プロフィールに戻る</a>
        </div>
    </div>
</x-app-layout>
