<x-app-layout>
    @section('title', 'ユーザー管理')
    <div class="max-w-6xl mx-auto">
        <div class="flex items-center justify-between mb-6">
            <h1 class="text-2xl font-bold text-gray-900">ユーザー管理</h1>
            <a href="{{ route('admin.dashboard') }}" class="furima-btn-outline text-sm">← ダッシュボード</a>
        </div>

        <form method="GET" class="mb-4 flex gap-2">
            <input type="text" name="q" value="{{ request('q') }}" placeholder="名前・メールで検索" class="furima-input w-64">
            <button type="submit" class="furima-btn-red text-sm">検索</button>
        </form>

        <div class="bg-white rounded-xl shadow-sm overflow-hidden">
            <table class="w-full text-sm">
                <thead class="bg-gray-50 text-gray-500 text-xs">
                    <tr>
                        <th class="px-4 py-3 text-left">ユーザー</th>
                        <th class="px-4 py-3 text-center">商品数</th>
                        <th class="px-4 py-3 text-center">購入数</th>
                        <th class="px-4 py-3 text-center">ステータス</th>
                        <th class="px-4 py-3 text-center">登録日</th>
                        <th class="px-4 py-3 text-center">操作</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @foreach($users as $u)
                    <tr class="hover:bg-gray-50">
                        <td class="px-4 py-3">
                            <div>
                                <p class="font-medium text-gray-900">{{ $u->name }}
                                    @if($u->is_admin)<span class="ml-1 text-xs text-red-500">管理者</span>@endif
                                    @if($u->is_verified_seller)<span class="ml-1 text-xs text-blue-500">✓認証</span>@endif
                                </p>
                                <p class="text-gray-400">{{ $u->email }}</p>
                            </div>
                        </td>
                        <td class="px-4 py-3 text-center">{{ $u->items_count }}</td>
                        <td class="px-4 py-3 text-center">{{ $u->purchases_count }}</td>
                        <td class="px-4 py-3 text-center">
                            @if($u->email_verified_at)
                                <span class="text-green-600 text-xs">メール認証済</span>
                            @else
                                <span class="text-gray-400 text-xs">未認証</span>
                            @endif
                        </td>
                        <td class="px-4 py-3 text-center text-gray-400">{{ $u->created_at->format('Y/m/d') }}</td>
                        <td class="px-4 py-3">
                            <div class="flex gap-1 justify-center">
                                <a href="{{ route('profile.user', $u) }}" target="_blank" class="text-xs text-blue-500 border border-blue-200 px-2 py-1 rounded hover:bg-blue-50">表示</a>
                                @if(!$u->is_verified_seller)
                                <form action="{{ route('admin.users.verify', $u) }}" method="POST">
                                    @csrf
                                    <button class="text-xs text-green-600 border border-green-200 px-2 py-1 rounded hover:bg-green-50">認証</button>
                                </form>
                                @endif
                                @if(!$u->is_admin)
                                <form action="{{ route('admin.users.ban', $u) }}" method="POST" onsubmit="return confirm('このユーザーをBANしますか？商品が全て非表示になります。')">
                                    @csrf
                                    <button class="text-xs text-red-500 border border-red-200 px-2 py-1 rounded hover:bg-red-50">BAN</button>
                                </form>
                                @endif
                            </div>
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="mt-4">{{ $users->withQueryString()->links() }}</div>
    </div>
</x-app-layout>
