<x-app-layout>
    <div class="max-w-5xl mx-auto">
        <div class="flex items-center gap-3 mb-6">
            <h1 class="text-xl font-bold text-gray-900">フォロー中の出品</h1>
            <span class="bg-red-100 text-red-600 text-xs px-2.5 py-1 rounded-full font-medium">
                {{ auth()->user()->followings()->count() }}人フォロー中
            </span>
        </div>

        @if($items->isEmpty())
            <x-empty-state message="フォロー中のユーザーの出品がありません">
                <a href="{{ route('items.index') }}" class="furima-btn-red inline-block w-auto px-8">商品一覧を見る</a>
            </x-empty-state>
        @else
            <div class="furima-grid" id="items-grid">
                @foreach($items as $item)
                    <x-item-card :item="$item" />
                @endforeach
            </div>

            <!-- 無限スクロール -->
            <div id="load-more-trigger" class="py-8 text-center text-gray-400 text-sm">
                @if($items->hasMorePages())
                    <span class="inline-flex items-center gap-2">
                        <svg class="animate-spin h-4 w-4" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path>
                        </svg>
                        読み込み中...
                    </span>
                    <span data-next-url="{{ $items->nextPageUrl() }}" class="hidden"></span>
                @else
                    すべて表示しました
                @endif
            </div>
        @endif
    </div>

    @if(!$items->isEmpty() && $items->hasMorePages())
    <script>
    (function() {
        let loading = false;
        let nextUrl = document.querySelector('[data-next-url]')?.dataset?.nextUrl;

        const observer = new IntersectionObserver(async (entries) => {
            if (!entries[0].isIntersecting || loading || !nextUrl) return;
            loading = true;

            try {
                const res = await fetch(nextUrl, { headers: { 'X-Requested-With': 'XMLHttpRequest' } });
                const html = await res.text();
                const parser = new DOMParser();
                const doc = parser.parseFromString(html, 'text/html');

                // グリッドに追加
                const newItems = doc.querySelectorAll('.furima-card');
                const grid = document.getElementById('items-grid');
                newItems.forEach(el => grid.appendChild(el));

                // 次のURLを取得
                const nextEl = doc.querySelector('[data-next-url]');
                nextUrl = nextEl?.dataset?.nextUrl || null;

                if (!nextUrl) {
                    document.getElementById('load-more-trigger').textContent = 'すべて表示しました';
                }
            } catch(e) {
                console.error(e);
            } finally {
                loading = false;
            }
        }, { rootMargin: '200px' });

        const trigger = document.getElementById('load-more-trigger');
        if (trigger) observer.observe(trigger);
    })();
    </script>
    @endif
</x-app-layout>
