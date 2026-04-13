<x-app-layout>
    <div class="max-w-lg mx-auto">
        <div class="bg-green-50 border border-green-200 rounded-xl p-5 mb-6">
            <p class="font-bold text-green-800 text-lg mb-1">2段階認証を有効にしました！</p>
            <p class="text-sm text-green-700">以下のリカバリーコードを安全な場所に保存してください。認証アプリが使えなくなった場合に使用できます。</p>
        </div>

        <div class="bg-white rounded-xl p-5 shadow-sm mb-6">
            <h2 class="font-semibold text-gray-900 mb-4">リカバリーコード（各コードは1回のみ使用可能）</h2>
            <div class="bg-gray-50 rounded-lg p-4 font-mono text-sm grid grid-cols-2 gap-2">
                @foreach($recoveryCodes as $code)
                    <span class="text-gray-800">{{ $code }}</span>
                @endforeach
            </div>
            <div class="mt-4 flex gap-3">
                <button onclick="copyRecoveryCodes()" class="text-sm border border-gray-300 px-4 py-2 rounded-lg hover:bg-gray-50 transition">
                    コピー
                </button>
            </div>
        </div>

        <a href="{{ route('profile.edit') }}" class="furima-btn-red block text-center">完了</a>
    </div>

    <script>
    function copyRecoveryCodes() {
        const codes = @json($recoveryCodes);
        navigator.clipboard.writeText(codes.join('\n')).then(() => {
            alert('コピーしました');
        });
    }
    </script>
</x-app-layout>
