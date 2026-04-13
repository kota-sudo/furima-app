<x-app-layout>
    @section('title', '振込申請管理')
    <div class="max-w-5xl mx-auto">
        <div class="flex items-center justify-between mb-6">
            <h1 class="text-2xl font-bold text-gray-900">振込申請管理</h1>
            <div class="flex gap-2">
                <a href="{{ route('admin.export.sales') }}" class="furima-btn-outline text-sm">売上CSV出力</a>
                <a href="{{ route('admin.dashboard') }}" class="furima-btn-outline text-sm">← ダッシュボード</a>
            </div>
        </div>

        <div class="flex gap-2 mb-4">
            @foreach(['pending'=>'申請中', 'approved'=>'承認済み', 'paid'=>'振込済み', 'rejected'=>'却下'] as $s => $label)
                <a href="{{ route('admin.payouts', ['status'=>$s]) }}"
                   class="px-3 py-2 rounded-lg text-sm font-medium transition {{ request('status','pending') === $s ? 'bg-red-500 text-white' : 'bg-white text-gray-600 border border-gray-200 hover:bg-gray-50' }}">
                    {{ $label }}
                </a>
            @endforeach
        </div>

        @if($payouts->isEmpty())
            <div class="bg-white rounded-xl p-12 text-center text-gray-400 shadow-sm">振込申請はありません</div>
        @else
        <div class="space-y-3">
            @foreach($payouts as $payout)
            <div class="bg-white rounded-xl p-5 shadow-sm" x-data="{ showReject: false }">
                <div class="flex items-start justify-between gap-4">
                    <div class="flex-1">
                        <div class="flex items-center gap-2 mb-2">
                            <span class="font-bold text-gray-900">{{ $payout->user->name }}</span>
                            <span class="text-xs px-2 py-0.5 rounded-full bg-{{ $payout->statusColor() }}-100 text-{{ $payout->statusColor() }}-700">{{ $payout->statusLabel() }}</span>
                        </div>
                        <p class="text-2xl font-bold text-red-500 mb-2">¥{{ number_format($payout->amount) }}</p>
                        <div class="text-sm text-gray-500 space-y-0.5">
                            <p>銀行: {{ $payout->bank_name }} {{ $payout->bank_branch }}</p>
                            <p>口座: {{ $payout->bank_account_type }} {{ $payout->bank_account_number }}</p>
                            <p>名義: {{ $payout->bank_account_name }}</p>
                        </div>
                        @if($payout->admin_note)
                            <p class="mt-2 text-sm text-red-500">メモ: {{ $payout->admin_note }}</p>
                        @endif
                        <p class="text-xs text-gray-400 mt-2">申請日: {{ $payout->created_at->format('Y/m/d H:i') }}</p>
                    </div>
                    @if($payout->status === 'pending')
                    <div class="flex flex-col gap-2 shrink-0">
                        <form action="{{ route('admin.payouts.approve', $payout) }}" method="POST">
                            @csrf
                            <button class="w-full text-sm bg-green-500 text-white px-4 py-2 rounded-lg hover:bg-green-600">承認</button>
                        </form>
                        <button @click="showReject = !showReject" class="text-sm border border-red-300 text-red-500 px-4 py-2 rounded-lg hover:bg-red-50">却下</button>
                        <div x-show="showReject" x-cloak class="mt-2">
                            <form action="{{ route('admin.payouts.reject', $payout) }}" method="POST">
                                @csrf
                                <textarea name="note" class="furima-input text-sm w-full mb-2" placeholder="却下理由" rows="2"></textarea>
                                <button class="w-full text-sm bg-red-500 text-white px-4 py-2 rounded-lg hover:bg-red-600">却下する</button>
                            </form>
                        </div>
                    </div>
                    @elseif($payout->status === 'approved')
                    <form action="{{ route('admin.payouts.complete', $payout) }}" method="POST">
                        @csrf
                        <button class="text-sm bg-blue-500 text-white px-4 py-2 rounded-lg hover:bg-blue-600" onclick="return confirm('振込完了にしますか？')">振込完了</button>
                    </form>
                    @endif
                </div>
            </div>
            @endforeach
        </div>
        <div class="mt-4">{{ $payouts->links() }}</div>
        @endif
    </div>
</x-app-layout>
