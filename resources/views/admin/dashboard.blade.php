<x-app-layout>
    @section('title', '管理者パネル')
    <div class="max-w-6xl mx-auto">
        <div class="flex items-center justify-between mb-6">
            <h1 class="text-2xl font-bold text-gray-900">管理者ダッシュボード</h1>
            <div class="flex gap-2 text-sm">
                <a href="{{ route('admin.users') }}" class="furima-btn-outline">ユーザー管理</a>
                <a href="{{ route('admin.items') }}" class="furima-btn-outline">商品管理</a>
                <a href="{{ route('admin.reports') }}" class="furima-btn-outline">通報管理</a>
                <a href="{{ route('admin.payouts') }}" class="furima-btn-outline">振込申請</a>
            </div>
        </div>

        <!-- KPI -->
        <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-6 gap-4 mb-8">
            @foreach([
                ['label'=>'ユーザー数', 'value'=>number_format($stats['users']), 'color'=>'blue'],
                ['label'=>'商品数',     'value'=>number_format($stats['items']), 'color'=>'purple'],
                ['label'=>'取引数',     'value'=>number_format($stats['purchases']), 'color'=>'green'],
                ['label'=>'手数料収入', 'value'=>'¥'.number_format($stats['revenue']), 'color'=>'orange'],
                ['label'=>'未処理通報', 'value'=>$stats['pending_reports'], 'color'=>'red'],
                ['label'=>'振込申請中', 'value'=>$stats['pending_payouts'], 'color'=>'yellow'],
            ] as $kpi)
            <div class="bg-white rounded-xl p-4 shadow-sm text-center border-t-4 border-{{ $kpi['color'] }}-400">
                <p class="text-xs text-gray-500 mb-1">{{ $kpi['label'] }}</p>
                <p class="text-2xl font-bold text-gray-900">{{ $kpi['value'] }}</p>
            </div>
            @endforeach
        </div>

        <div class="grid md:grid-cols-2 gap-6">
            <!-- 最近の取引 -->
            <div class="bg-white rounded-xl shadow-sm overflow-hidden">
                <div class="p-4 border-b border-gray-100 flex items-center justify-between">
                    <h2 class="font-bold text-gray-900">最近の取引</h2>
                    <a href="{{ route('admin.export.sales') }}" class="text-xs text-red-500 hover:underline">CSV出力</a>
                </div>
                <div class="divide-y divide-gray-50">
                    @foreach($recentPurchases as $p)
                    <div class="px-4 py-3 flex items-center gap-3">
                        <img src="{{ $p->item->mainImageUrl() }}" class="w-10 h-10 object-cover rounded-lg bg-gray-100 shrink-0">
                        <div class="flex-1 min-w-0">
                            <p class="text-sm font-medium text-gray-900 truncate">{{ $p->item->name }}</p>
                            <p class="text-xs text-gray-400">{{ $p->user->name }} · {{ $p->created_at->format('m/d') }}</p>
                        </div>
                        <div class="text-right shrink-0">
                            <p class="text-sm font-bold text-gray-900">¥{{ number_format($p->item->price) }}</p>
                            <span class="inline-block text-xs px-2 py-0.5 rounded-full bg-{{ $p->orderStatusColor() }}-100 text-{{ $p->orderStatusColor() }}-700">{{ $p->orderStatusLabel() }}</span>
                        </div>
                    </div>
                    @endforeach
                </div>
            </div>

            <!-- 最近のユーザー -->
            <div class="bg-white rounded-xl shadow-sm overflow-hidden">
                <div class="p-4 border-b border-gray-100">
                    <h2 class="font-bold text-gray-900">最近の登録ユーザー</h2>
                </div>
                <div class="divide-y divide-gray-50">
                    @foreach($recentUsers as $u)
                    <div class="px-4 py-3 flex items-center gap-3">
                        <div class="w-9 h-9 rounded-full bg-red-100 text-red-500 font-bold flex items-center justify-center shrink-0 text-sm">
                            {{ mb_substr($u->name, 0, 1) }}
                        </div>
                        <div class="flex-1 min-w-0">
                            <p class="text-sm font-medium text-gray-900">
                                {{ $u->name }}
                                @if($u->is_verified_seller)<span class="ml-1 text-xs text-blue-500">✓認証済み</span>@endif
                                @if($u->is_admin)<span class="ml-1 text-xs text-red-500">管理者</span>@endif
                            </p>
                            <p class="text-xs text-gray-400">{{ $u->email }} · {{ $u->created_at->format('m/d') }}</p>
                        </div>
                        <div class="flex gap-1 shrink-0">
                            @if(!$u->is_verified_seller)
                            <form action="{{ route('admin.users.verify', $u) }}" method="POST">
                                @csrf
                                <button class="text-xs bg-blue-50 text-blue-600 px-2 py-1 rounded hover:bg-blue-100">認証</button>
                            </form>
                            @endif
                            @if(!$u->is_admin)
                            <form action="{{ route('admin.users.ban', $u) }}" method="POST" onsubmit="return confirm('BANしますか？')">
                                @csrf
                                <button class="text-xs bg-red-50 text-red-500 px-2 py-1 rounded hover:bg-red-100">BAN</button>
                            </form>
                            @endif
                        </div>
                    </div>
                    @endforeach
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
