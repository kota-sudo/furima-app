<x-app-layout>
    <div class="max-w-2xl mx-auto">
        <div class="flex items-center justify-between mb-6">
            <h1 class="text-2xl font-bold text-gray-900">通知</h1>
            @if(auth()->user()->unreadNotificationsCount() > 0)
                <form action="{{ route('notifications.read-all') }}" method="POST">
                    @csrf @method('PATCH')
                    <button type="submit" class="text-sm text-red-500 hover:underline">すべて既読にする</button>
                </form>
            @endif
        </div>

        <div class="bg-white rounded-xl shadow-sm overflow-hidden">
            @forelse($notifications as $notification)
                <div class="furima-notification {{ $notification->read_at ? '' : 'unread' }}">
                    <div class="w-2 h-2 rounded-full flex-shrink-0 mt-1.5 {{ $notification->read_at ? 'bg-gray-200' : 'bg-red-500' }}"></div>
                    <div class="flex-1">
                        @if($notification->type === 'new_comment')
                            <p class="text-sm text-gray-800">
                                <span class="font-medium">{{ $notification->data['commenter_name'] ?? '誰か' }}</span>
                                さんが
                                <span class="font-medium">「{{ $notification->data['item_name'] ?? '商品' }}」</span>
                                にコメントしました
                            </p>
                            @if(isset($notification->data['comment_body']))
                                <p class="text-xs text-gray-500 mt-0.5">「{{ Str::limit($notification->data['comment_body'], 50) }}」</p>
                            @endif
                        @elseif($notification->type === 'price_drop')
                            <p class="text-sm text-gray-800">
                                <span class="text-orange-500 font-bold">値下げ通知</span>
                                ｜いいね中の
                                <span class="font-medium">「{{ $notification->data['item_name'] ?? '商品' }}」</span>
                                が値下げされました
                            </p>
                            <p class="text-xs text-gray-500 mt-0.5">
                                ¥{{ number_format($notification->data['old_price'] ?? 0) }} →
                                <span class="text-red-500 font-bold">¥{{ number_format($notification->data['new_price'] ?? 0) }}</span>
                            </p>
                        @elseif($notification->type === 'negotiation_request')
                            <p class="text-sm text-gray-800">
                                <span class="font-medium">{{ $notification->data['requester_name'] ?? '誰か' }}</span>
                                さんから値下げ交渉が届いています
                            </p>
                        @elseif($notification->type === 'negotiation_accepted')
                            <p class="text-sm text-gray-800">
                                値下げ交渉が<span class="text-green-600 font-bold">承認</span>されました。今すぐ購入できます！
                            </p>
                        @elseif($notification->type === 'negotiation_rejected')
                            <p class="text-sm text-gray-800">
                                値下げ交渉が断られました
                            </p>
                        @elseif($notification->type === 'new_device_login')
                            <p class="text-sm text-gray-800">
                                <span class="text-red-500 font-bold">新しいデバイス</span>からログインがありました
                            </p>
                            <p class="text-xs text-gray-500 mt-0.5">IP: {{ $notification->data['ip'] ?? '不明' }}</p>
                        @else
                            <p class="text-sm text-gray-800">新しい通知があります</p>
                        @endif
                        <p class="text-xs text-gray-400 mt-1">{{ $notification->created_at->diffForHumans() }}</p>
                    </div>
                    @if(!$notification->read_at)
                        <form action="{{ route('notifications.read', $notification) }}" method="POST">
                            @csrf @method('PATCH')
                            <button type="submit" class="text-xs text-red-500 hover:underline flex-shrink-0">既読にする</button>
                        </form>
                    @endif
                    @if(isset($notification->data['url']))
                        <a href="{{ $notification->data['url'] }}" class="text-xs text-gray-400 hover:text-red-500 flex-shrink-0 ml-2">見る →</a>
                    @elseif(isset($notification->data['item_id']))
                        <a href="{{ route('items.show', $notification->data['item_id']) }}" class="text-xs text-gray-400 hover:text-red-500 flex-shrink-0 ml-2">商品へ →</a>
                    @endif
                </div>
            @empty
                <div class="py-16 text-center text-gray-400">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-12 w-12 mx-auto mb-3 opacity-30" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9" />
                    </svg>
                    <p>通知はありません</p>
                </div>
            @endforelse
        </div>

        <div class="furima-pagination">{{ $notifications->links() }}</div>
    </div>
</x-app-layout>
