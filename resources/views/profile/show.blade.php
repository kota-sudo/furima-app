<x-app-layout>
    <div class="max-w-5xl mx-auto">
        <!-- プロフィールヘッダー -->
        <div class="bg-white rounded-xl p-6 shadow-sm mb-6">
            <div class="flex items-start gap-5">
                @if($user->profile_image)
                    <img src="{{ asset('storage/' . $user->profile_image) }}" alt="{{ $user->name }}" class="furima-profile-avatar">
                @else
                    <div class="furima-profile-avatar-default">{{ mb_substr($user->name, 0, 1) }}</div>
                @endif
                <div class="flex-1">
                    <h1 class="text-xl font-bold text-gray-900">{{ $user->name }}</h1>

                    <!-- 評価 -->
                    @if($avgRating > 0)
                        <div class="flex items-center gap-2 mt-1">
                            <div class="furima-stars">
                                @for($i = 1; $i <= 5; $i++)
                                    <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4 {{ $i <= round($avgRating) ? 'text-yellow-400' : 'text-gray-300' }}" viewBox="0 0 20 20" fill="currentColor">
                                        <path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z" />
                                    </svg>
                                @endfor
                            </div>
                            <span class="text-sm text-gray-600">{{ $avgRating }} / 5（{{ $reviewsReceived->count() }}件）</span>
                        </div>
                    @endif

                    @if($user->profile_text)
                        <p class="text-sm text-gray-600 mt-2">{{ $user->profile_text }}</p>
                    @endif
                </div>

                @auth
                    @if(auth()->id() !== $user->id)
                        <div class="flex flex-col gap-2">
                            @php $isFollowing = auth()->user()->isFollowing($user); @endphp
                            @if($isFollowing)
                                <form action="{{ route('follows.destroy', $user) }}" method="POST">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="text-sm border border-gray-300 text-gray-600 px-4 py-2 rounded-full hover:bg-gray-50 transition w-full">
                                        フォロー中
                                    </button>
                                </form>
                            @else
                                <form action="{{ route('follows.store', $user) }}" method="POST">
                                    @csrf
                                    <button type="submit" class="text-sm border border-red-300 text-red-500 px-4 py-2 rounded-full hover:bg-red-50 transition w-full">
                                        フォローする
                                    </button>
                                </form>
                            @endif
                            @if($isBlocked)
                                <form action="{{ route('blocks.destroy', $user) }}" method="POST">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="text-sm text-gray-400 text-xs hover:text-red-500 transition">ブロック解除</button>
                                </form>
                            @else
                                <form action="{{ route('blocks.store', $user) }}" method="POST" onsubmit="return confirm('このユーザーをブロックしますか？')">
                                    @csrf
                                    <button type="submit" class="text-sm text-gray-400 text-xs hover:text-red-500 transition">ブロック</button>
                                </form>
                            @endif
                        </div>
                    @endif
                @endauth
            </div>

            <!-- フォロー統計 -->
            <div class="mt-4 pt-4 border-t border-gray-100 flex gap-6 text-sm">
                <div>
                    <span class="font-bold text-gray-900">{{ $user->followings()->count() }}</span>
                    <span class="text-gray-400 ml-1">フォロー中</span>
                </div>
                <div>
                    <span class="font-bold text-gray-900">{{ $user->followers()->count() }}</span>
                    <span class="text-gray-400 ml-1">フォロワー</span>
                </div>
            </div>

            <!-- レビュー分布グラフ -->
            @if($reviewsReceived->count() > 0)
                <div class="mt-4 pt-4 border-t border-gray-100">
                    @php
                        $total = $reviewsReceived->count();
                        $dist  = collect([5,4,3,2,1])->mapWithKeys(fn($r) => [
                            $r => $reviewsReceived->where('rating', $r)->count()
                        ]);
                    @endphp
                    <div class="space-y-1">
                        @foreach($dist as $star => $count)
                            <div class="flex items-center gap-2 text-xs">
                                <span class="w-4 text-right text-gray-500">{{ $star }}</span>
                                <svg xmlns="http://www.w3.org/2000/svg" class="h-3 w-3 text-yellow-400 flex-shrink-0" viewBox="0 0 20 20" fill="currentColor">
                                    <path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z" />
                                </svg>
                                <div class="flex-1 bg-gray-100 rounded-full h-2 overflow-hidden">
                                    <div class="h-2 rounded-full {{ $star >= 4 ? 'bg-yellow-400' : ($star == 3 ? 'bg-orange-300' : 'bg-red-300') }}"
                                         style="width: {{ $total > 0 ? round($count / $total * 100) : 0 }}%">
                                    </div>
                                </div>
                                <span class="w-6 text-gray-400">{{ $count }}</span>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif

            <!-- レビュー一覧 -->
            @if($reviewsReceived->count() > 0)
                <div class="mt-6 pt-6 border-t border-gray-100">
                    <h2 class="text-base font-semibold text-gray-800 mb-3">受け取ったレビュー</h2>
                    <div class="space-y-3">
                        @foreach($reviewsReceived as $review)
                            <div class="flex gap-3">
                                @if($review->reviewer->profile_image)
                                    <img src="{{ asset('storage/' . $review->reviewer->profile_image) }}" class="w-8 h-8 rounded-full object-cover flex-shrink-0">
                                @else
                                    <div class="w-8 h-8 rounded-full bg-red-100 text-red-500 text-xs font-bold flex items-center justify-center flex-shrink-0">
                                        {{ mb_substr($review->reviewer->name, 0, 1) }}
                                    </div>
                                @endif
                                <div>
                                    <div class="flex items-center gap-2">
                                        <span class="text-sm font-medium text-gray-700">{{ $review->reviewer->name }}</span>
                                        <div class="flex">
                                            @for($i = 1; $i <= 5; $i++)
                                                <svg xmlns="http://www.w3.org/2000/svg" class="h-3.5 w-3.5 {{ $i <= $review->rating ? 'text-yellow-400' : 'text-gray-300' }}" viewBox="0 0 20 20" fill="currentColor">
                                                    <path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z" />
                                                </svg>
                                            @endfor
                                        </div>
                                    </div>
                                    @if($review->body)
                                        <p class="text-sm text-gray-600">{{ $review->body }}</p>
                                    @endif
                                    <p class="text-xs text-gray-400">{{ $review->created_at->diffForHumans() }}</p>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif
        </div>

        <!-- 出品一覧 -->
        <h2 class="furima-section-title">出品中の商品（{{ $items->total() }}件）</h2>

        @if($items->count() > 0)
            <div class="furima-grid">
                @foreach($items as $item)
                    <x-item-card :item="$item" />
                @endforeach
            </div>
            <div class="furima-pagination">{{ $items->links() }}</div>
        @else
            <x-empty-state message="出品中の商品はありません" />
        @endif
    </div>
</x-app-layout>
