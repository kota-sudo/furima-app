<x-app-layout>
    @section('title', '商品管理')
    <div class="max-w-6xl mx-auto">
        <div class="flex items-center justify-between mb-6">
            <h1 class="text-2xl font-bold text-gray-900">商品管理</h1>
            <a href="{{ route('admin.dashboard') }}" class="furima-btn-outline text-sm">← ダッシュボード</a>
        </div>

        <form method="GET" class="mb-4 flex gap-2">
            <input type="text" name="q" value="{{ request('q') }}" placeholder="商品名で検索" class="furima-input w-64">
            <button type="submit" class="furima-btn-red text-sm">検索</button>
        </form>

        <div class="bg-white rounded-xl shadow-sm overflow-hidden">
            <table class="w-full text-sm">
                <thead class="bg-gray-50 text-gray-500 text-xs">
                    <tr>
                        <th class="px-4 py-3 text-left">商品</th>
                        <th class="px-4 py-3 text-left">出品者</th>
                        <th class="px-4 py-3 text-center">価格</th>
                        <th class="px-4 py-3 text-center">状態</th>
                        <th class="px-4 py-3 text-center">操作</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @foreach($items as $item)
                    <tr class="hover:bg-gray-50 {{ $item->is_banned ? 'opacity-50' : '' }}">
                        <td class="px-4 py-3">
                            <div class="flex items-center gap-3">
                                <img src="{{ $item->mainImageUrl() }}" class="w-10 h-10 object-cover rounded-lg bg-gray-100 shrink-0">
                                <div class="min-w-0">
                                    <p class="font-medium text-gray-900 truncate max-w-[200px]">{{ $item->name }}</p>
                                    <p class="text-gray-400">{{ $item->category?->name }}</p>
                                </div>
                            </div>
                        </td>
                        <td class="px-4 py-3 text-gray-600">{{ $item->user?->name }}</td>
                        <td class="px-4 py-3 text-center font-bold text-gray-900">¥{{ number_format($item->price) }}</td>
                        <td class="px-4 py-3 text-center">
                            @if($item->is_banned)
                                <span class="text-xs text-red-500 bg-red-50 px-2 py-0.5 rounded-full">非表示</span>
                            @elseif($item->is_sold)
                                <span class="text-xs text-gray-400 bg-gray-100 px-2 py-0.5 rounded-full">売切れ</span>
                            @elseif($item->is_draft)
                                <span class="text-xs text-yellow-600 bg-yellow-50 px-2 py-0.5 rounded-full">下書き</span>
                            @elseif($item->deleted_at)
                                <span class="text-xs text-gray-400 bg-gray-100 px-2 py-0.5 rounded-full">削除済み</span>
                            @else
                                <span class="text-xs text-green-600 bg-green-50 px-2 py-0.5 rounded-full">出品中</span>
                            @endif
                        </td>
                        <td class="px-4 py-3">
                            <div class="flex gap-1 justify-center">
                                @unless($item->deleted_at)
                                <a href="{{ route('items.show', $item) }}" target="_blank" class="text-xs text-blue-500 border border-blue-200 px-2 py-1 rounded hover:bg-blue-50">表示</a>
                                @if($item->is_banned)
                                <form action="{{ route('admin.items.unban', $item) }}" method="POST">
                                    @csrf
                                    <button class="text-xs text-green-600 border border-green-200 px-2 py-1 rounded hover:bg-green-50">再表示</button>
                                </form>
                                @else
                                <form action="{{ route('admin.items.ban', $item) }}" method="POST" onsubmit="return confirm('この商品を非表示にしますか？')">
                                    @csrf
                                    <button class="text-xs text-red-500 border border-red-200 px-2 py-1 rounded hover:bg-red-50">非表示</button>
                                </form>
                                @endif
                                @endunless
                            </div>
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="mt-4">{{ $items->withQueryString()->links() }}</div>
    </div>
</x-app-layout>
