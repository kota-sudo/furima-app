@section('title', $item->name)
@section('description', mb_substr(strip_tags($item->description), 0, 120))
@section('og_type', 'product')
@section('og_image', $item->mainImageUrl())

<x-app-layout>
    <!-- 画像ズームオーバーレイ -->
    <div x-data="imageZoom()" @keydown.escape.window="close()">
        <div x-show="zoomed" x-cloak @click.self="close()"
             class="fixed inset-0 z-[9998] bg-black/90 flex items-center justify-center p-4"
             x-transition:enter="transition duration-200" x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100"
             x-transition:leave="transition duration-150" x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0">
            <button @click="close()" class="absolute top-4 right-4 text-white/80 hover:text-white text-3xl leading-none">&times;</button>
            <button x-show="images.length > 1" @click="prev()" class="absolute left-4 text-white/80 hover:text-white text-4xl leading-none px-2">&#8249;</button>
            <img :src="images[current]" class="max-h-[90vh] max-w-full rounded-lg shadow-2xl object-contain" x-transition:enter="transition duration-150" x-transition:enter-start="opacity-0 scale-95" x-transition:enter-end="opacity-100 scale-100">
            <button x-show="images.length > 1" @click="next()" class="absolute right-4 text-white/80 hover:text-white text-4xl leading-none px-2">&#8250;</button>
            <div x-show="images.length > 1" class="absolute bottom-4 flex gap-2">
                <template x-for="(img, i) in images" :key="i">
                    <button @click="current = i" class="w-2 h-2 rounded-full transition" :class="i === current ? 'bg-white' : 'bg-white/40'"></button>
                </template>
            </div>
        </div>

    <div class="max-w-5xl mx-auto" x-data="{ mainImg: '{{ $item->mainImageUrl() }}', mainIdx: 0 }">
        <div class="grid grid-cols-1 md:grid-cols-2 gap-8">

            <!-- 左：画像 -->
            <div>
                <div class="furima-card-img-wrap rounded-xl aspect-square relative cursor-zoom-in"
                     @click="$dispatch('open-zoom', { idx: mainIdx })">
                    <img :src="mainImg" alt="{{ $item->name }}" class="furima-detail-img-main">
                    @if($item->is_sold)
                        <div class="furima-card-sold-badge rounded-xl">
                            <span class="furima-card-sold-text">SOLD OUT</span>
                        </div>
                    @endif
                    <div class="absolute bottom-2 right-2 bg-black/40 text-white text-xs px-2 py-1 rounded-lg pointer-events-none">
                        <svg class="w-4 h-4 inline-block mr-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                        拡大
                    </div>
                </div>

                @if($item->images->count() > 0)
                    <div class="furima-detail-sub-imgs">
                        <img src="{{ $item->mainImageUrl() }}"
                             alt="メイン画像"
                             class="furima-detail-sub-img"
                             @click="mainImg = '{{ $item->mainImageUrl() }}'; mainIdx = 0">
                        @foreach($item->images as $img)
                            <img src="{{ $img->url() }}"
                                 alt="サブ画像{{ $loop->iteration }}"
                                 class="furima-detail-sub-img"
                                 @click="mainImg = '{{ $img->url() }}'; mainIdx = {{ $loop->iteration }}">
                        @endforeach
                    </div>
                @endif
            </div>

            <!-- 右：詳細 -->
            <div>
                <div class="flex items-start justify-between gap-3 mb-2">
                    <h1 class="furima-detail-title">{{ $item->name }}</h1>
                    @if($item->is_draft)
                        <span class="bg-gray-200 text-gray-600 text-xs px-2 py-1 rounded-full whitespace-nowrap">下書き</span>
                    @endif
                </div>

                <p class="furima-detail-price">{{ $item->formattedPrice() }}</p>

                <!-- アクションボタン -->
                <div class="flex gap-3 mb-6">
                    @auth
                        @if(!$isOwner)
                            @if($isFavorited)
                                <form action="{{ route('favorites.destroy', $item) }}" method="POST">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="furima-btn-fav active">
                                        <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor">
                                            <path fill-rule="evenodd" d="M3.172 5.172a4 4 0 015.656 0L10 6.343l1.172-1.171a4 4 0 115.656 5.656L10 17.657l-6.828-6.829a4 4 0 010-5.656z" clip-rule="evenodd" />
                                        </svg>
                                        お気に入り済み（{{ $item->favorites->count() }}）
                                    </button>
                                </form>
                            @else
                                <form action="{{ route('favorites.store', $item) }}" method="POST">
                                    @csrf
                                    <button type="submit" class="furima-btn-fav">
                                        <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z" />
                                        </svg>
                                        お気に入り（{{ $item->favorites->count() }}）
                                    </button>
                                </form>
                            @endif
                        @else
                            <span class="text-sm text-gray-400 flex items-center gap-1">
                                <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z" />
                                </svg>
                                {{ $item->favorites->count() }}
                            </span>
                        @endif
                    @else
                        <a href="{{ route('login') }}" class="furima-btn-fav">
                            <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z" />
                            </svg>
                            お気に入り（{{ $item->favorites->count() }}）
                        </a>
                    @endauth
                </div>

                <!-- 購入・取引ボタン -->
                @auth
                    @if($isOwner)
                        <div class="flex flex-wrap gap-2 mb-6">
                            <a href="{{ route('items.edit', $item) }}" class="furima-btn-outline text-center">編集する</a>
                            <a href="{{ route('items.create', ['from' => $item->id]) }}"
                               class="border-2 border-orange-300 text-orange-500 hover:bg-orange-50 font-bold py-3 px-5 rounded-full transition text-sm">
                                複製して出品
                            </a>
                            <form action="{{ route('items.destroy', $item) }}" method="POST" onsubmit="return confirm('この商品を削除しますか？')">
                                @csrf @method('DELETE')
                                <button type="submit" class="border-2 border-gray-400 text-gray-500 hover:border-red-400 hover:text-red-500 font-bold py-3 px-5 rounded-full transition text-sm">削除</button>
                            </form>
                        </div>
                    @elseif($isPurchased)
                        <div class="mb-6">
                            <a href="{{ route('messages.show', $item->purchase) }}" class="furima-btn-red block text-center">取引メッセージへ</a>
                        </div>
                    @elseif($item->is_sold)
                        <button disabled class="furima-btn-red mb-6 opacity-50 cursor-not-allowed">売り切れ</button>
                    @else
                        <a href="{{ route('purchases.checkout', $item) }}" class="furima-btn-red block text-center mb-3">
                            購入手続きへ
                        </a>
                        @php $inCart = auth()->user()->cartItems()->where('item_id', $item->id)->exists(); @endphp
                        @if($inCart)
                            <form action="{{ route('cart.destroy', $item) }}" method="POST" class="mb-6">
                                @csrf @method('DELETE')
                                <button type="submit" class="w-full border-2 border-gray-300 text-gray-600 hover:bg-gray-50 font-bold py-3 rounded-full transition text-sm">
                                    カートから削除
                                </button>
                            </form>
                        @else
                            <form action="{{ route('cart.store', $item) }}" method="POST" class="mb-6">
                                @csrf
                                <button type="submit" class="w-full border-2 border-red-300 text-red-500 hover:bg-red-50 font-bold py-3 rounded-full transition text-sm">
                                    カートに追加
                                </button>
                            </form>
                        @endif
                    @endif
                @else
                    <a href="{{ route('login') }}" class="furima-btn-red block text-center mb-3">ログインして購入する</a>
                    <a href="{{ route('login') }}" class="w-full border-2 border-red-300 text-red-500 hover:bg-red-50 font-bold py-3 rounded-full transition text-sm block text-center mb-6">
                        カートに追加
                    </a>
                @endauth

                <!-- 比較に追加 -->
                @php $compareIds = session('compare_items', []); @endphp
                @if(in_array($item->id, $compareIds))
                    <form action="{{ route('compare.remove', $item) }}" method="POST" class="mb-4">
                        @csrf @method('DELETE')
                        <button type="submit" class="w-full text-sm border border-blue-300 text-blue-500 hover:bg-blue-50 py-2 rounded-full transition flex items-center justify-center gap-1">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 17V7m0 10a2 2 0 01-2 2H5a2 2 0 01-2-2V7a2 2 0 012-2h2a2 2 0 012 2m0 10a2 2 0 002 2h2a2 2 0 002-2M9 7a2 2 0 012-2h2a2 2 0 012 2m0 10V7"/></svg>
                            比較リストから削除（<a href="{{ route('compare.index') }}" class="underline">リストを見る</a>）
                        </button>
                    </form>
                @elseif(count($compareIds) < 3)
                    <form action="{{ route('compare.add', $item) }}" method="POST" class="mb-4">
                        @csrf
                        <button type="submit" class="w-full text-sm border border-blue-300 text-blue-500 hover:bg-blue-50 py-2 rounded-full transition flex items-center justify-center gap-1">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 17V7m0 10a2 2 0 01-2 2H5a2 2 0 01-2-2V7a2 2 0 012-2h2a2 2 0 012 2m0 10a2 2 0 002 2h2a2 2 0 002-2M9 7a2 2 0 012-2h2a2 2 0 012 2m0 10V7"/></svg>
                            比較に追加（{{ count($compareIds) }}/3）
                        </button>
                    </form>
                @else
                    <div class="mb-4 text-center text-xs text-gray-400">
                        比較リストが満杯です。<a href="{{ route('compare.index') }}" class="text-blue-500 underline">リストを確認する</a>
                    </div>
                @endif

                <!-- タグ -->
                @if($item->tags->count() > 0)
                    <div class="flex flex-wrap gap-1.5 mb-4">
                        @foreach($item->tags as $tag)
                            <a href="{{ route('items.index', ['tag' => $tag->name]) }}"
                               class="text-xs px-3 py-1 rounded-full bg-gray-100 text-gray-600 hover:bg-red-50 hover:text-red-500 transition">
                                # {{ $tag->name }}
                            </a>
                        @endforeach
                    </div>
                @endif

                <!-- 商品情報テーブル -->
                <table class="furima-detail-table mb-6">
                    <tr>
                        <th>カテゴリ</th>
                        <td>
                            <a href="{{ route('items.index', ['category_id' => $item->category_id]) }}" class="text-red-500 hover:underline">
                                {{ $item->category->name }}
                            </a>
                        </td>
                    </tr>
                    <tr>
                        <th>商品の状態</th>
                        <td>{{ $item->condition }}</td>
                    </tr>
                    <tr>
                        <th>送料</th>
                        <td>{{ $item->shipping_fee_burden }}</td>
                    </tr>
                    @if($item->shipping_area)
                    <tr>
                        <th>発送元</th>
                        <td>{{ $item->shipping_area }}</td>
                    </tr>
                    @endif
                    @if($item->shipping_days)
                    <tr>
                        <th>発送目安</th>
                        <td>{{ $item->shipping_days }}</td>
                    </tr>
                    @endif
                </table>

                <!-- 出品者情報 -->
                <div class="bg-gray-50 rounded-xl p-4">
                    <div class="flex items-center justify-between">
                        <a href="{{ route('profile.user', $item->user) }}" class="flex items-center gap-3 hover:opacity-80 transition flex-1 min-w-0">
                            @if($item->user->profile_image)
                                <img src="{{ asset('storage/' . $item->user->profile_image) }}" alt="{{ $item->user->name }}" class="w-12 h-12 rounded-full object-cover flex-shrink-0">
                            @else
                                <div class="w-12 h-12 rounded-full bg-red-100 text-red-500 font-bold text-lg flex items-center justify-center flex-shrink-0">
                                    {{ mb_substr($item->user->name, 0, 1) }}
                                </div>
                            @endif
                            <div class="min-w-0">
                                <p class="font-medium text-gray-800 truncate">{{ $item->user->name }}</p>
                                <p class="text-xs text-gray-400">出品者のプロフィールを見る →</p>
                            </div>
                        </a>

                        @auth
                            @if(!$isOwner)
                                @php $isFollowing = auth()->user()->isFollowing($item->user); @endphp
                                @if($isFollowing)
                                    <form action="{{ route('follows.destroy', $item->user) }}" method="POST">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="text-xs border border-gray-300 text-gray-600 px-3 py-1.5 rounded-full hover:bg-gray-100 transition flex-shrink-0">
                                            フォロー中
                                        </button>
                                    </form>
                                @else
                                    <form action="{{ route('follows.store', $item->user) }}" method="POST">
                                        @csrf
                                        <button type="submit" class="text-xs border border-red-300 text-red-500 px-3 py-1.5 rounded-full hover:bg-red-50 transition flex-shrink-0">
                                            フォロー
                                        </button>
                                    </form>
                                @endif
                            @endif
                        @endauth
                    </div>

                    @auth
                        @if(!$isOwner)
                            <div class="mt-3 pt-3 border-t border-gray-200 flex items-center gap-3">
                                @php
                                    $isBlocked = \App\Models\Block::where('blocker_id', auth()->id())->where('blocked_id', $item->user_id)->exists();
                                @endphp
                                @if($isBlocked)
                                    <form action="{{ route('blocks.destroy', $item->user) }}" method="POST">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="text-xs text-gray-400 hover:text-red-500">ブロック解除</button>
                                    </form>
                                @else
                                    <form action="{{ route('blocks.store', $item->user) }}" method="POST" onsubmit="return confirm('このユーザーをブロックしますか？')">
                                        @csrf
                                        <button type="submit" class="text-xs text-gray-400 hover:text-red-500">ブロック</button>
                                    </form>
                                @endif
                                <!-- ⑲ 通報 -->
                                <button onclick="document.getElementById('report-modal-user').classList.remove('hidden')"
                                    class="text-xs text-gray-400 hover:text-red-500">通報</button>
                            </div>
                        @endif
                    @endauth
                </div>

                <!-- ⑧ シェアボタン -->
                <div class="mt-4 pt-4 border-t border-gray-100">
                    <p class="text-xs text-gray-400 mb-2">この商品をシェア</p>
                    <div class="flex gap-2">
                        <a href="https://twitter.com/intent/tweet?text={{ urlencode($item->name . ' - ' . $item->formattedPrice()) }}&url={{ urlencode(route('items.show', $item)) }}"
                           target="_blank" rel="noopener"
                           class="flex items-center gap-1 text-xs bg-black text-white px-3 py-1.5 rounded-full hover:bg-gray-800 transition">
                            <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="currentColor"><path d="M18.244 2.25h3.308l-7.227 8.26 8.502 11.24H16.17l-4.714-6.231-5.401 6.231H2.746l7.73-8.835L1.254 2.25H8.08l4.253 5.622zm-1.161 17.52h1.833L7.084 4.126H5.117z"/></svg>
                            X でシェア
                        </a>
                        <a href="https://social-plugins.line.me/lineit/share?url={{ urlencode(route('items.show', $item)) }}"
                           target="_blank" rel="noopener"
                           class="flex items-center gap-1 text-xs bg-green-500 text-white px-3 py-1.5 rounded-full hover:bg-green-600 transition">
                            <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="currentColor"><path d="M19.365 9.863c.349 0 .63.285.63.631 0 .345-.281.63-.63.63H17.61v1.125h1.755c.349 0 .63.283.63.63 0 .344-.281.629-.63.629h-2.386c-.345 0-.627-.285-.627-.629V8.108c0-.345.282-.63.627-.63h2.386c.349 0 .63.285.63.63 0 .349-.281.63-.63.63H17.61v1.125h1.755zm-3.855 3.016c0 .27-.174.51-.432.596-.064.021-.133.031-.199.031-.211 0-.391-.09-.51-.25l-2.443-3.317v2.94c0 .344-.279.629-.631.629-.346 0-.626-.285-.626-.629V8.108c0-.27.173-.51.43-.595.06-.023.136-.033.194-.033.195 0 .375.104.495.254l2.462 3.33V8.108c0-.345.282-.63.63-.63.345 0 .63.285.63.63v4.771zm-5.741 0c0 .344-.282.629-.631.629-.345 0-.627-.285-.627-.629V8.108c0-.345.282-.63.627-.63.349 0 .631.285.631.63v4.771zm-2.466.629H4.917c-.345 0-.63-.285-.63-.629V8.108c0-.345.285-.63.63-.63.348 0 .63.285.63.63v4.141h1.756c.348 0 .629.283.629.630 0 .344-.281.629-.629.629M24 10.314C24 4.943 18.615.572 12 .572S0 4.943 0 10.314c0 4.811 4.27 8.842 10.035 9.608.391.082.923.258 1.058.59.12.301.079.766.038 1.08l-.164 1.02c-.045.301-.24 1.186 1.049.645 1.291-.539 6.916-4.078 9.436-6.975C23.176 14.393 24 12.458 24 10.314"/></svg>
                            LINE でシェア
                        </a>
                        <button onclick="navigator.clipboard.writeText('{{ route('items.show', $item) }}').then(()=>alert('URLをコピーしました'))"
                            class="flex items-center gap-1 text-xs bg-gray-200 text-gray-700 px-3 py-1.5 rounded-full hover:bg-gray-300 transition">
                            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 16H6a2 2 0 01-2-2V6a2 2 0 012-2h8a2 2 0 012 2v2m-6 12h8a2 2 0 002-2v-8a2 2 0 00-2-2h-8a2 2 0 00-2 2v8a2 2 0 002 2z"/></svg>
                            URLコピー
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <!-- ⑤ 値下げ交渉セクション -->
        @auth
        @if(!$isOwner && !$item->is_sold)
        <div class="mt-6 bg-white rounded-xl p-6 shadow-sm">
            <h2 class="furima-section-title">値下げ交渉</h2>

            @if($myNegotiation)
                @if($myNegotiation->status === 'pending')
                    <div class="bg-yellow-50 border border-yellow-200 rounded-lg p-4 text-sm">
                        <p class="font-medium text-yellow-800">交渉中</p>
                        <p class="text-yellow-700 mt-1">{{ $myNegotiation->formattedPrice() }} で交渉申請済み。出品者の返答をお待ちください。</p>
                    </div>
                @elseif($myNegotiation->status === 'accepted')
                    <div class="bg-green-50 border border-green-200 rounded-lg p-4 text-sm">
                        <p class="font-medium text-green-800">交渉成立！</p>
                        <p class="text-green-700 mt-1">{{ $myNegotiation->formattedPrice() }} に値下げされました。今すぐ購入できます。</p>
                    </div>
                @elseif($myNegotiation->status === 'rejected')
                    <div class="bg-red-50 border border-red-200 rounded-lg p-4 text-sm">
                        <p class="font-medium text-red-700">交渉が断られました</p>
                    </div>
                @endif
            @else
                <p class="text-sm text-gray-500 mb-3">希望する価格を入力して出品者に交渉できます。</p>
                <form action="{{ route('negotiations.store', $item) }}" method="POST" class="flex gap-2 items-end">
                    @csrf
                    <div>
                        <label class="furima-label text-xs">希望価格（現在 {{ $item->formattedPrice() }}）</label>
                        <div class="relative">
                            <span class="absolute left-3 top-1/2 -translate-y-1/2 text-gray-400 text-sm">¥</span>
                            <input type="number" name="requested_price" class="furima-input pl-7 w-40"
                                min="1" max="{{ $item->price - 1 }}" required placeholder="例: {{ number_format($item->price * 0.9) }}">
                        </div>
                    </div>
                    <button type="submit" class="bg-orange-500 hover:bg-orange-600 text-white text-sm font-medium px-4 py-2.5 rounded-lg transition">
                        交渉する
                    </button>
                </form>
                @error('requested_price')<p class="furima-error">{{ $message }}</p>@enderror
            @endif
        </div>
        @endif

        @if($isOwner && $pendingNegotiation)
        <div class="mt-6 bg-orange-50 border border-orange-200 rounded-xl p-6 shadow-sm">
            <h2 class="text-base font-bold text-orange-700 mb-3">値下げ交渉が届いています</h2>
            <p class="text-sm text-gray-700 mb-3">
                <span class="font-medium">{{ $pendingNegotiation->requester->name }}</span> さんが
                <span class="font-bold text-orange-600">{{ $pendingNegotiation->formattedPrice() }}</span>
                （現在価格 {{ $item->formattedPrice() }}）を希望しています。
            </p>
            <div class="flex gap-2">
                <form action="{{ route('negotiations.accept', $pendingNegotiation) }}" method="POST">
                    @csrf @method('PATCH')
                    <button type="submit" class="bg-green-500 hover:bg-green-600 text-white text-sm font-medium px-4 py-2 rounded-lg transition">
                        承認する（価格を更新）
                    </button>
                </form>
                <form action="{{ route('negotiations.reject', $pendingNegotiation) }}" method="POST">
                    @csrf @method('PATCH')
                    <button type="submit" class="bg-gray-400 hover:bg-gray-500 text-white text-sm font-medium px-4 py-2 rounded-lg transition">
                        断る
                    </button>
                </form>
            </div>
        </div>
        @endif
        @endauth

        <!-- 商品説明 -->
        <div class="mt-8 bg-white rounded-xl p-6 shadow-sm">
            <h2 class="furima-section-title">商品の説明</h2>
            <p class="text-gray-700 text-sm whitespace-pre-line leading-relaxed">{{ $item->description }}</p>
        </div>

        <!-- コメント（リアルタイム更新対応） -->
        <div class="mt-6 bg-white rounded-xl p-6 shadow-sm" x-data="realtimeComments({{ $item->id }})">
            <h2 class="furima-section-title">コメント（<span x-text="commentCount">{{ $item->comments->count() }}</span>）</h2>

            <div class="mb-6" id="comments-list">
                @forelse($item->comments as $comment)
                    <div class="furima-comment" id="comment-{{ $comment->id }}">
                        <a href="{{ route('profile.user', $comment->user) }}">
                            @if($comment->user->profile_image)
                                <img src="{{ asset('storage/' . $comment->user->profile_image) }}" alt="{{ $comment->user->name }}" class="furima-comment-avatar">
                            @else
                                <div class="furima-comment-avatar bg-red-100 text-red-500 font-bold text-sm flex items-center justify-center">
                                    {{ mb_substr($comment->user->name, 0, 1) }}
                                </div>
                            @endif
                        </a>
                        <div class="furima-comment-body">
                            <div class="flex items-center justify-between">
                                <p class="furima-comment-name">{{ $comment->user->name }}</p>
                                @auth
                                    @if(auth()->id() === $comment->user_id)
                                        <form action="{{ route('comments.destroy', $comment) }}" method="POST" onsubmit="return confirm('削除しますか？')">
                                            @csrf @method('DELETE')
                                            <button type="submit" class="text-xs text-gray-400 hover:text-red-500">削除</button>
                                        </form>
                                    @endif
                                @endauth
                            </div>
                            <p class="furima-comment-text">{{ $comment->body }}</p>
                            <p class="furima-comment-date">{{ $comment->created_at->diffForHumans() }}</p>
                        </div>
                    </div>
                @empty
                    <p class="text-gray-400 text-sm text-center py-4">まだコメントはありません</p>
                @endforelse
            </div>

            <!-- コメント投稿フォーム -->
            @auth
                <form action="{{ route('comments.store', $item) }}" method="POST">
                    @csrf
                    <div class="flex gap-3">
                        @if(auth()->user()->profile_image)
                            <img src="{{ asset('storage/' . auth()->user()->profile_image) }}" alt="" class="w-9 h-9 rounded-full object-cover flex-shrink-0">
                        @else
                            <div class="w-9 h-9 rounded-full bg-red-100 text-red-500 font-bold text-sm flex items-center justify-center flex-shrink-0">
                                {{ mb_substr(auth()->user()->name, 0, 1) }}
                            </div>
                        @endif
                        <div class="flex-1">
                            <textarea name="body" rows="2" placeholder="コメントを入力..." class="furima-textarea min-h-[60px]" required maxlength="500">{{ old('body') }}</textarea>
                            @error('body')<p class="furima-error">{{ $message }}</p>@enderror
                            <div class="flex justify-end mt-2">
                                <button type="submit" class="bg-red-500 hover:bg-red-600 text-white text-sm font-medium px-5 py-2 rounded-full transition">投稿する</button>
                            </div>
                        </div>
                    </div>
                </form>
            @else
                <div class="text-center py-4 bg-gray-50 rounded-xl">
                    <p class="text-sm text-gray-500 mb-2">コメントするにはログインが必要です</p>
                    <a href="{{ route('login') }}" class="text-red-500 hover:underline text-sm font-medium">ログイン</a>
                </div>
            @endauth
        </div>
    </div>

    <!-- ⑤ 類似商品 (#5: カテゴリ名を明示して納得感を出す) -->
    @if($similarItems->isNotEmpty())
    <div class="mt-8">
        <h2 class="text-base font-bold text-gray-900 mb-4 flex items-center gap-2">
            同じカテゴリの商品
            @if($item->category)
                <span class="text-xs font-normal text-gray-400 bg-gray-100 px-2 py-0.5 rounded-full">
                    {{ $item->category->name }}
                </span>
            @endif
        </h2>
        <div class="furima-grid">
            @foreach($similarItems as $similar)
                <x-item-card :item="$similar" />
            @endforeach
        </div>
    </div>
    @endif

    <!-- ⑲ 通報モーダル（商品） -->
    <div id="report-modal-item" class="hidden fixed inset-0 z-50 flex items-center justify-center bg-black/50">
        <div class="bg-white rounded-xl p-6 w-full max-w-md mx-4 shadow-xl">
            <h3 class="font-bold text-gray-900 mb-4">この商品を通報</h3>
            <form action="{{ route('reports.store') }}" method="POST">
                @csrf
                <input type="hidden" name="reportable_type" value="item">
                <input type="hidden" name="reportable_id" value="{{ $item->id }}">
                <div class="mb-4">
                    <label class="furima-label">通報理由 *</label>
                    <select name="reason" class="furima-select" required>
                        @foreach(\App\Models\Report::$reasons as $key => $label)
                            <option value="{{ $key }}">{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="mb-4">
                    <label class="furima-label">詳細（任意）</label>
                    <textarea name="body" class="furima-textarea min-h-[80px]" maxlength="500" placeholder="詳しい状況を教えてください"></textarea>
                </div>
                <div class="flex gap-2">
                    <button type="submit" class="furima-btn-red">通報する</button>
                    <button type="button" onclick="document.getElementById('report-modal-item').classList.add('hidden')" class="furima-btn-outline">キャンセル</button>
                </div>
            </form>
        </div>
    </div>

    <!-- ⑲ 通報モーダル（ユーザー） -->
    @auth
    @if(!$isOwner)
    <div id="report-modal-user" class="hidden fixed inset-0 z-50 flex items-center justify-center bg-black/50">
        <div class="bg-white rounded-xl p-6 w-full max-w-md mx-4 shadow-xl">
            <h3 class="font-bold text-gray-900 mb-4">このユーザーを通報</h3>
            <form action="{{ route('reports.store') }}" method="POST">
                @csrf
                <input type="hidden" name="reportable_type" value="user">
                <input type="hidden" name="reportable_id" value="{{ $item->user_id }}">
                <div class="mb-4">
                    <label class="furima-label">通報理由 *</label>
                    <select name="reason" class="furima-select" required>
                        @foreach(\App\Models\Report::$reasons as $key => $label)
                            <option value="{{ $key }}">{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="mb-4">
                    <label class="furima-label">詳細（任意）</label>
                    <textarea name="body" class="furima-textarea min-h-[80px]" maxlength="500"></textarea>
                </div>
                <div class="flex gap-2">
                    <button type="submit" class="furima-btn-red">通報する</button>
                    <button type="button" onclick="document.getElementById('report-modal-user').classList.add('hidden')" class="furima-btn-outline">キャンセル</button>
                </div>
            </form>
        </div>
    </div>
    @endif
    @endauth

    <script>
    function imageZoom() {
        const allImages = [
            '{{ $item->mainImageUrl() }}'
            @foreach($item->images as $img)
            , '{{ $img->url() }}'
            @endforeach
        ];
        return {
            images: allImages,
            current: 0,
            zoomed: false,
            init() {
                this.$el.addEventListener('open-zoom', (e) => {
                    this.current = e.detail.idx ?? 0;
                    this.zoomed = true;
                });
            },
            open(idx) { this.current = idx; this.zoomed = true; },
            close() { this.zoomed = false; },
            next() { this.current = (this.current + 1) % this.images.length; },
            prev() { this.current = (this.current - 1 + this.images.length) % this.images.length; },
        };
    }

    function realtimeComments(itemId) {
        return {
            commentCount: {{ $item->comments->count() }},
            init() {
                // Reverb接続（laravel-echo が app.js でセットアップされている前提）
                if (typeof window.Echo === 'undefined') return;

                window.Echo.channel(`item.${itemId}`)
                    .listen('NewCommentPosted', (data) => {
                        this.commentCount++;
                        const list = document.getElementById('comments-list');
                        const empty = list.querySelector('.text-center');
                        if (empty) empty.remove();

                        const html = `
                            <div class="furima-comment">
                                <div class="furima-comment-avatar bg-red-100 text-red-500 font-bold text-sm flex items-center justify-center">
                                    ${data.user_name.charAt(0)}
                                </div>
                                <div class="furima-comment-body">
                                    <p class="furima-comment-name">${data.user_name}</p>
                                    <p class="furima-comment-text">${data.body.replace(/</g,'&lt;')}</p>
                                    <p class="furima-comment-date">${data.created_at}</p>
                                </div>
                            </div>`;
                        list.insertAdjacentHTML('beforeend', html);
                    });
            }
        };
    }
    </script>
    </div>{{-- /imageZoom x-data --}}
</x-app-layout>
