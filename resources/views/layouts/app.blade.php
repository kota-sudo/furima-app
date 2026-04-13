<!DOCTYPE html>
<html lang="ja">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>@hasSection('title')@yield('title') | {{ config('app.name') }}@else{{ config('app.name', 'フリマアプリ') }}@endif</title>

        <!-- OGP -->
        <meta property="og:site_name" content="{{ config('app.name') }}">
        <meta property="og:type" content="@hasSection('og_type')@yield('og_type')@else website @endif">
        <meta property="og:title" content="@hasSection('title')@yield('title') | {{ config('app.name') }}@else{{ config('app.name') }}@endif">
        <meta property="og:description" content="@hasSection('description')@yield('description')@else フリマアプリ - 不要なものを売って、欲しいものを見つけよう @endif">
        <meta property="og:image" content="@hasSection('og_image')@yield('og_image')@else{{ asset('images/ogp-default.png') }}@endif">
        <meta property="og:url" content="{{ url()->current() }}">
        <meta name="twitter:card" content="summary_large_image">
        <meta name="description" content="@hasSection('description')@yield('description')@else フリマアプリ - 不要なものを売って、欲しいものを見つけよう @endif">

        <!-- PWA -->
        <link rel="manifest" href="/manifest.json">
        <meta name="theme-color" content="#ef4444">
        <link rel="apple-touch-icon" href="/icons/icon-192.png">

        <!-- Fonts -->
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=noto-sans-jp:400,500,700&display=swap" rel="stylesheet" />

        <!-- Scripts -->
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="font-sans antialiased bg-gray-50 dark:bg-gray-900 dark:text-gray-100" x-data x-bind:class="$store.darkMode.on ? 'dark' : ''" x-init="$store.darkMode.init()">

        <!-- ヘッダー -->
        <header class="furima-header">
            <div class="furima-header-inner">
                <!-- ロゴ -->
                <a href="{{ route('items.index') }}" class="furima-logo">
                    フリマ
                </a>

                <!-- 検索バー（サジェスト付き） -->
                <div class="furima-search-form" x-data="searchSuggest()" @click.away="close()">
                    <form action="{{ route('items.index') }}" method="GET" class="flex-1 flex" @submit="close()">
                        <input
                            type="text"
                            name="keyword"
                            value="{{ request('keyword') }}"
                            placeholder="なんでも売り買いできる"
                            class="furima-search-input"
                            x-model="query"
                            @input.debounce.300ms="suggest()"
                            @focus="suggest()"
                            autocomplete="off"
                        >
                        <button type="submit" class="furima-search-btn">
                            <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                            </svg>
                        </button>
                    </form>
                    <!-- サジェストドロップダウン -->
                    <div x-show="open && (results.items.length || results.tags.length)" x-cloak
                         class="absolute top-full left-0 right-0 mt-1 bg-white rounded-xl shadow-lg border border-gray-100 z-50 overflow-hidden">
                        <template x-if="results.items.length">
                            <div>
                                <p class="px-4 py-2 text-xs text-gray-400 font-medium bg-gray-50">商品名</p>
                                <template x-for="item in results.items" :key="item">
                                    <a :href="'/?keyword=' + encodeURIComponent(item)"
                                       class="flex items-center gap-2 px-4 py-2.5 hover:bg-gray-50 text-sm text-gray-700">
                                        <svg class="w-4 h-4 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                                        <span x-text="item"></span>
                                    </a>
                                </template>
                            </div>
                        </template>
                        <template x-if="results.tags.length">
                            <div>
                                <p class="px-4 py-2 text-xs text-gray-400 font-medium bg-gray-50">タグ</p>
                                <template x-for="tag in results.tags" :key="tag.name">
                                    <a :href="'/?tag=' + encodeURIComponent(tag.name)"
                                       class="flex items-center justify-between px-4 py-2.5 hover:bg-gray-50 text-sm">
                                        <span class="flex items-center gap-2 text-gray-700">
                                            <span class="text-orange-400">#</span>
                                            <span x-text="tag.name"></span>
                                        </span>
                                        <span class="text-xs text-gray-400" x-text="tag.count + '件'"></span>
                                    </a>
                                </template>
                            </div>
                        </template>
                    </div>
                </div>

                <!-- ナビ -->
                <nav class="furima-nav">
                    <!-- ランキング -->
                    <a href="{{ route('ranking.index') }}" class="furima-nav-link hidden md:block">ランキング</a>

                    <!-- 比較リンク（アイテムあるときのみ） -->
                    @php $compareCount = count(session('compare_items', [])); @endphp
                    @if($compareCount > 0)
                        <a href="{{ route('compare.index') }}" class="furima-nav-link hidden md:flex items-center gap-1 bg-white/20 rounded-full px-2 py-0.5 text-sm">
                            比較 <span class="bg-yellow-400 text-gray-800 text-xs rounded-full w-4 h-4 flex items-center justify-center font-bold">{{ $compareCount }}</span>
                        </a>
                    @endif

                    <!-- ダークモード切替 -->
                    <button @click="$store.darkMode.toggle()" class="furima-nav-icon" title="ダークモード切替">
                        <svg x-show="!$store.darkMode.on" class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20.354 15.354A9 9 0 018.646 3.646 9.003 9.003 0 0012 21a9.003 9.003 0 008.354-5.646z"/></svg>
                        <svg x-show="$store.darkMode.on" x-cloak class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 3v1m0 16v1m9-9h-1M4 12H3m15.364 6.364l-.707-.707M6.343 6.343l-.707-.707m12.728 0l-.707.707M6.343 17.657l-.707.707M16 12a4 4 0 11-8 0 4 4 0 018 0z"/></svg>
                    </button>

                    @auth
                        <!-- フィード -->
                        <a href="{{ route('feed') }}" class="furima-nav-link hidden md:block">フォロー</a>

                        <!-- カート -->
                        <a href="{{ route('cart.index') }}" class="furima-nav-icon relative">
                            <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 11-4 0 2 2 0 014 0z" />
                            </svg>
                            @php $cartCount = auth()->user()->cartCount(); @endphp
                            @if($cartCount > 0)
                                <span class="furima-badge">{{ $cartCount > 9 ? '9+' : $cartCount }}</span>
                            @endif
                        </a>

                        <!-- 通知 -->
                        <a href="{{ route('notifications.index') }}" class="furima-nav-icon relative">
                            <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9" />
                            </svg>
                            @php $unread = auth()->user()->unreadNotificationsCount(); @endphp
                            @if($unread > 0)
                                <span class="furima-badge">{{ $unread > 99 ? '99+' : $unread }}</span>
                            @endif
                        </a>

                        <!-- マイページ -->
                        <a href="{{ route('dashboard') }}" class="furima-nav-link">マイページ</a>

                        <!-- 出品 -->
                        <a href="{{ route('items.create') }}" class="furima-btn-primary">出品する</a>

                        <!-- ユーザーメニュー -->
                        <div class="relative" x-data="{ open: false }">
                            <button @click="open = !open" class="furima-avatar-btn">
                                @if(auth()->user()->profile_image)
                                    <img src="{{ asset('storage/' . auth()->user()->profile_image) }}" alt="アバター" class="furima-avatar">
                                @else
                                    <div class="furima-avatar furima-avatar-default">
                                        {{ mb_substr(auth()->user()->name, 0, 1) }}
                                    </div>
                                @endif
                            </button>
                            <div x-show="open" @click.away="open = false" x-cloak class="furima-dropdown">
                                <div class="furima-dropdown-header">{{ auth()->user()->name }}</div>
                                @php $balance = auth()->user()->pointBalance(); @endphp
                                @if($balance > 0)
                                    <a href="{{ route('points.index') }}" class="furima-dropdown-item">
                                        <span class="text-orange-500 font-bold">{{ number_format($balance) }}pt</span> 保有中
                                    </a>
                                @endif
                                <a href="{{ route('profile.edit') }}" class="furima-dropdown-item">プロフィール編集</a>
                                <a href="{{ route('dashboard') }}" class="furima-dropdown-item">マイページ</a>
                                <a href="{{ route('sales.index') }}" class="furima-dropdown-item">売上ダッシュボード</a>
                                <a href="{{ route('points.index') }}" class="furima-dropdown-item">ポイント履歴</a>
                                <a href="{{ route('addresses.index') }}" class="furima-dropdown-item">住所帳</a>
                                <a href="{{ route('payouts.index') }}" class="furima-dropdown-item">売上・振込申請</a>
                                <a href="{{ route('notification-settings.edit') }}" class="furima-dropdown-item">通知設定</a>
                                <a href="{{ route('two-factor.show') }}" class="furima-dropdown-item">2段階認証設定</a>
                                @if(auth()->user()->is_admin)
                                    <a href="{{ route('admin.dashboard') }}" class="furima-dropdown-item text-red-500 font-medium">管理者パネル</a>
                                @endif
                                <form method="POST" action="{{ route('logout') }}">
                                    @csrf
                                    <button type="submit" class="furima-dropdown-item text-red-500 w-full text-left">ログアウト</button>
                                </form>
                            </div>
                        </div>
                    @else
                        <a href="{{ route('login') }}" class="furima-nav-link">ログイン</a>
                        <a href="{{ route('register') }}" class="furima-btn-primary">会員登録</a>
                    @endauth
                </nav>
            </div>
        </header>

        <!-- トースト通知 -->
        <div id="toast-container" class="fixed top-4 right-4 z-[9999] flex flex-col gap-2 pointer-events-none" aria-live="polite"></div>

        @if(session('success'))
            <script>
                document.addEventListener('DOMContentLoaded', () => showToast('success', @json(session('success'))));
            </script>
        @endif
        @if(session('error'))
            <script>
                document.addEventListener('DOMContentLoaded', () => showToast('error', @json(session('error'))));
            </script>
        @endif
        @if(session('info'))
            <script>
                document.addEventListener('DOMContentLoaded', () => showToast('info', @json(session('info'))));
            </script>
        @endif

        <!-- メインコンテンツ -->
        <main class="furima-main">
            {{ $slot }}
        </main>

        <!-- #8: 出品FAB（ログイン済み・スマホで特に有効） -->
        @auth
        <a href="{{ route('items.create') }}"
           class="furima-fab"
           title="出品する">
            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4"/>
            </svg>
            <span class="hidden xs:inline sm:inline">出品する</span>
        </a>
        @endauth

        <!-- フッター -->
        <footer class="furima-footer">
            <div class="max-w-7xl mx-auto px-4 py-6">
                <div class="flex flex-col sm:flex-row items-center justify-between gap-3">
                    <p class="text-gray-400 text-sm">&copy; {{ date('Y') }} フリマアプリ. All rights reserved.</p>
                    <nav class="flex items-center gap-4 text-xs text-gray-400">
                        <a href="{{ route('contact.index') }}"
                           class="hover:text-red-500 transition">お問い合わせ</a>
                        <a href="{{ route('ranking.index') }}"
                           class="hover:text-red-500 transition">ランキング</a>
                        <a href="{{ route('items.index') }}"
                           class="hover:text-red-500 transition">商品一覧</a>
                    </nav>
                </div>
            </div>
        </footer>

        <script>
        document.addEventListener('alpine:init', () => {
            Alpine.store('darkMode', {
                on: false,
                init() {
                    this.on = localStorage.getItem('darkMode') === 'true'
                        || (!localStorage.getItem('darkMode') && window.matchMedia('(prefers-color-scheme: dark)').matches);
                },
                toggle() {
                    this.on = !this.on;
                    localStorage.setItem('darkMode', this.on);
                    document.documentElement.classList.toggle('dark', this.on);
                }
            });
        });
        </script>
        <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
        <script>
        if ('serviceWorker' in navigator) {
            window.addEventListener('load', () => {
                navigator.serviceWorker.register('/sw.js').catch(() => {});
            });
        }
        </script>

        <!-- グローバル状態 -->
        <script>
        window.__isLoggedIn = {{ Auth::check() ? 'true' : 'false' }};
        window.__favoritedIds = new Set({{ Auth::check() ? json_encode(Auth::user()->favorites()->pluck('item_id')->toArray()) : '[]' }});
        </script>

        <!-- ハートボタンJS -->
        <script>
        function heartBtn(itemId, initialCount) {
            return {
                liked: window.__favoritedIds.has(itemId),
                count: initialCount,
                async toggle() {
                    if (!window.__isLoggedIn) {
                        window.location.href = '/login';
                        return;
                    }
                    const method = this.liked ? 'DELETE' : 'POST';
                    const csrfToken = document.querySelector('meta[name="csrf-token"]').content;
                    try {
                        const res = await fetch(`/items/${itemId}/favorites`, {
                            method,
                            headers: {
                                'X-CSRF-TOKEN': csrfToken,
                                'Accept': 'application/json',
                            }
                        });
                        if (res.ok) {
                            this.liked = !this.liked;
                            this.count += this.liked ? 1 : -1;
                            if (this.liked) window.__favoritedIds.add(itemId);
                            else window.__favoritedIds.delete(itemId);
                        }
                    } catch(e) {}
                }
            };
        }
        </script>

        <!-- 検索サジェストJS -->
        <script>
        function searchSuggest() {
            return {
                query: '{{ request('keyword') }}',
                results: { items: [], tags: [] },
                open: false,
                async suggest() {
                    if (!this.query || this.query.length < 1) { this.results = { items: [], tags: [] }; this.open = false; return; }
                    try {
                        const res = await fetch(`/api/suggest?q=${encodeURIComponent(this.query)}`);
                        this.results = await res.json();
                        this.open = this.results.items.length > 0 || this.results.tags.length > 0;
                    } catch(e) {}
                },
                close() { this.open = false; }
            };
        }
        </script>

        <!-- トーストJS -->
        <script>
        function showToast(type, message, duration = 4000) {
            const container = document.getElementById('toast-container');
            if (!container) return;

            const colors = {
                success: 'bg-green-500',
                error:   'bg-red-500',
                info:    'bg-blue-500',
                warning: 'bg-yellow-500',
            };
            const icons = {
                success: '<svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>',
                error:   '<svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>',
                info:    '<svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>',
                warning: '<svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01M12 2a10 10 0 100 20A10 10 0 0012 2z"/></svg>',
            };

            const toast = document.createElement('div');
            toast.className = `pointer-events-auto flex items-center gap-3 px-4 py-3 rounded-xl shadow-lg text-white text-sm font-medium max-w-sm translate-x-full transition-all duration-300 ${colors[type] || colors.info}`;
            toast.innerHTML = `${icons[type] || icons.info}<span class="flex-1">${message}</span><button onclick="this.closest('.pointer-events-auto').remove()" class="ml-2 opacity-70 hover:opacity-100 text-lg leading-none">&times;</button>`;

            container.appendChild(toast);
            requestAnimationFrame(() => {
                requestAnimationFrame(() => toast.classList.replace('translate-x-full', 'translate-x-0'));
            });

            setTimeout(() => {
                toast.classList.replace('translate-x-0', 'translate-x-full');
                setTimeout(() => toast.remove(), 300);
            }, duration);
        }
        </script>
    </body>
</html>
