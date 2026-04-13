<x-app-layout>
    <div class="max-w-5xl mx-auto">
        <!-- プロフィールヘッダー -->
        <div class="bg-white rounded-xl p-6 shadow-sm mb-6">
            <div class="flex items-center gap-5">
                @if($user->profile_image)
                    <img src="{{ asset('storage/' . $user->profile_image) }}" alt="{{ $user->name }}" class="furima-profile-avatar">
                @else
                    <div class="furima-profile-avatar-default">{{ mb_substr($user->name, 0, 1) }}</div>
                @endif
                <div class="flex-1 min-w-0">
                    <h1 class="text-xl font-bold text-gray-900">{{ $user->name }}</h1>
                    @if($user->profile_text)
                        <p class="text-sm text-gray-500 mt-1 truncate">{{ $user->profile_text }}</p>
                    @endif
                </div>
                <a href="{{ route('profile.edit') }}" class="text-sm text-red-500 hover:underline border border-red-300 px-4 py-2 rounded-full hover:bg-red-50 transition flex-shrink-0">
                    プロフィール編集
                </a>
            </div>
            <!-- 統計バー -->
            <div class="mt-4 pt-4 border-t border-gray-100 flex flex-wrap gap-4 text-center text-sm">
                <div>
                    <span class="font-bold text-gray-900">{{ $user->followings()->count() }}</span>
                    <span class="text-gray-400 ml-1">フォロー中</span>
                </div>
                <div>
                    <span class="font-bold text-gray-900">{{ $user->followers()->count() }}</span>
                    <span class="text-gray-400 ml-1">フォロワー</span>
                </div>
                @php $balance = $user->pointBalance(); @endphp
                @if($balance > 0)
                <a href="{{ route('points.index') }}" class="text-orange-500 font-bold hover:underline">
                    {{ number_format($balance) }}pt
                    <span class="text-gray-400 font-normal text-xs ml-0.5">保有</span>
                </a>
                @endif
                <a href="{{ route('sales.index') }}" class="text-red-500 hover:underline text-sm">
                    売上ダッシュボード →
                </a>
            </div>
        </div>

        <!-- タブ -->
        <div class="furima-tab-list">
            <a href="{{ route('dashboard', ['tab' => 'selling']) }}" class="furima-tab {{ $tab === 'selling' ? 'active' : '' }}">出品中（{{ $sellingItems->count() }}）</a>
            <a href="{{ route('dashboard', ['tab' => 'sold']) }}" class="furima-tab {{ $tab === 'sold' ? 'active' : '' }}">売り切れ（{{ $soldItems->count() }}）</a>
            <a href="{{ route('dashboard', ['tab' => 'draft']) }}" class="furima-tab {{ $tab === 'draft' ? 'active' : '' }}">下書き（{{ $draftItems->count() }}）</a>
            <a href="{{ route('dashboard', ['tab' => 'purchased']) }}" class="furima-tab {{ $tab === 'purchased' ? 'active' : '' }}">購入済み（{{ $purchasedItems->count() }}）</a>
            <a href="{{ route('dashboard', ['tab' => 'favorites']) }}" class="furima-tab {{ $tab === 'favorites' ? 'active' : '' }}">お気に入り（{{ $favoriteItems->count() }}）</a>
            <a href="{{ route('dashboard', ['tab' => 'history']) }}" class="furima-tab {{ $tab === 'history' ? 'active' : '' }}">閲覧履歴</a>
        </div>

        @if($tab === 'selling')
            @if($sellingItems->count() > 0)
                <div class="furima-grid">
                    @foreach($sellingItems as $item)
                        <x-item-card :item="$item" />
                    @endforeach
                </div>
            @else
                <x-empty-state message="出品中の商品はありません">
                    <a href="{{ route('items.create') }}" class="furima-btn-red inline-block w-auto px-8">出品する</a>
                </x-empty-state>
            @endif

        @elseif($tab === 'sold')
            @if($soldItems->count() > 0)
                <div class="furima-grid">
                    @foreach($soldItems as $item)
                        <x-item-card :item="$item" />
                    @endforeach
                </div>
            @else
                <x-empty-state message="売り切れ商品はありません" />
            @endif

        @elseif($tab === 'draft')
            @if($draftItems->count() > 0)
                <div class="furima-grid">
                    @foreach($draftItems as $item)
                        <x-item-card :item="$item" />
                    @endforeach
                </div>
            @else
                <x-empty-state message="下書き中の商品はありません" />
            @endif

        @elseif($tab === 'purchased')
            @if($purchasedItems->count() > 0)
                <div class="space-y-3">
                    @foreach($purchasedItems as $item)
                        <div class="bg-white rounded-xl p-4 shadow-sm flex items-center gap-4">
                            <img src="{{ $item->mainImageUrl() }}" alt="{{ $item->name }}" class="w-16 h-16 object-cover rounded-lg flex-shrink-0">
                            <div class="flex-1 min-w-0">
                                <p class="font-medium text-gray-800 truncate">{{ $item->name }}</p>
                                <p class="text-sm text-gray-500">{{ $item->formattedPrice() }}</p>
                                <p class="text-xs text-gray-400">出品者: {{ $item->user->name }}</p>
                            </div>
                            <div class="flex gap-2 flex-shrink-0">
                                <a href="{{ route('messages.show', $item->purchase) }}" class="text-sm text-red-500 border border-red-300 px-3 py-1.5 rounded-full hover:bg-red-50 transition">取引メッセージ</a>
                                @if(!$item->purchase->review)
                                    <a href="{{ route('reviews.create', $item->purchase) }}" class="text-sm text-yellow-600 border border-yellow-300 px-3 py-1.5 rounded-full hover:bg-yellow-50 transition">レビューする</a>
                                @else
                                    <span class="text-xs text-gray-400 py-1.5">レビュー済み</span>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>
            @else
                <x-empty-state message="購入した商品はありません" />
            @endif

        @elseif($tab === 'favorites')
            @if($favoriteItems->count() > 0)
                <div class="furima-grid">
                    @foreach($favoriteItems as $item)
                        <x-item-card :item="$item" />
                    @endforeach
                </div>
            @else
                <x-empty-state message="お気に入り商品はありません" />
            @endif

        @elseif($tab === 'history')
            @if($recentItems->count() > 0)
                <div class="furima-grid">
                    @foreach($recentItems as $item)
                        <x-item-card :item="$item" />
                    @endforeach
                </div>
            @else
                <x-empty-state message="閲覧履歴はありません" />
            @endif
        @endif
    </div>
</x-app-layout>
