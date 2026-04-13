<x-app-layout>
    @section('title', '売上・振込申請')
    <div class="max-w-2xl mx-auto">
        <h1 class="text-2xl font-bold text-gray-900 mb-6">売上・振込申請</h1>

        <!-- 残高カード -->
        <div class="bg-gradient-to-r from-red-500 to-red-600 rounded-2xl p-6 text-white mb-6 shadow-lg">
            <p class="text-red-100 text-sm mb-1">振込可能残高</p>
            <p class="text-4xl font-bold mb-4">¥{{ number_format($available) }}</p>
            <div class="flex gap-4 text-sm text-red-100">
                <span>累計売上 ¥{{ number_format($earned) }}</span>
                <span>申請済み ¥{{ number_format($requested) }}</span>
            </div>
            @if($available >= 1000)
                <a href="{{ route('payouts.create') }}" class="mt-4 inline-block bg-white text-red-500 font-bold px-6 py-2 rounded-full hover:bg-red-50 transition text-sm">
                    振込申請する
                </a>
            @else
                <p class="mt-4 text-red-200 text-sm">※ 1,000円以上から申請できます</p>
            @endif
        </div>

        <!-- 申請履歴 -->
        <h2 class="text-lg font-bold text-gray-900 mb-3">申請履歴</h2>
        @if($requests->isEmpty())
            <div class="bg-white rounded-xl p-10 text-center text-gray-400 shadow-sm">申請履歴はありません</div>
        @else
            <div class="space-y-3">
                @foreach($requests as $req)
                <div class="bg-white rounded-xl p-4 shadow-sm flex items-center justify-between gap-4">
                    <div>
                        <p class="font-bold text-gray-900 text-lg">¥{{ number_format($req->amount) }}</p>
                        <p class="text-sm text-gray-500">{{ $req->bank_name }} {{ $req->bank_account_number }}</p>
                        <p class="text-xs text-gray-400">{{ $req->created_at->format('Y年m月d日') }}申請</p>
                        @if($req->admin_note)
                            <p class="text-xs text-red-500 mt-1">{{ $req->admin_note }}</p>
                        @endif
                    </div>
                    <span class="shrink-0 text-sm px-3 py-1.5 rounded-full font-medium bg-{{ $req->statusColor() }}-100 text-{{ $req->statusColor() }}-700">
                        {{ $req->statusLabel() }}
                    </span>
                </div>
                @endforeach
            </div>
            <div class="mt-4">{{ $requests->links() }}</div>
        @endif
    </div>
</x-app-layout>
