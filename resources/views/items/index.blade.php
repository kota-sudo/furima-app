<x-app-layout>

{{-- #3: ゲスト向け CTA バナー --}}
@guest
<div class="bg-red-50 border border-red-100 rounded-xl px-4 py-3 mb-4 flex items-center justify-between gap-3">
    <p class="text-sm text-red-700">
        <span class="font-bold">会員登録無料</span>
        ― 出品・購入・いいねができます
    </p>
    <div class="flex items-center gap-2 shrink-0">
        <a href="{{ route('register') }}"
           class="bg-red-500 hover:bg-red-600 text-white text-xs font-bold px-3 py-1.5 rounded-full transition">
            無料登録
        </a>
        <a href="{{ route('login') }}"
           class="text-xs text-red-500 hover:underline">ログイン</a>
    </div>
</div>
@endguest

{{-- ══════════════════════════════════════════════════════
     #6: カテゴリバー — 最初の8件を表示、それ以降は折りたたみ
══════════════════════════════════════════════════════════ --}}
<div class="border-b border-gray-100 -mt-6 -mx-4 px-4 mb-4"
     x-data="{ expanded: false }">
    <div class="overflow-x-auto scrollbar-hide sm:overflow-visible">
        {{-- sm以上: 折り返し表示。sm未満: 横スクロール --}}
        <div class="flex gap-1.5 py-2.5 whitespace-nowrap sm:flex-wrap sm:whitespace-normal">
            <a href="{{ route('items.index', request()->except(['category_id','page'])) }}"
               class="furima-filter-chip {{ !request('category_id') ? 'active' : '' }}">
                すべて
            </a>
            @foreach($categories as $i => $cat)
                <a href="{{ route('items.index', array_merge(request()->except(['category_id','page']), ['category_id' => $cat->id])) }}"
                   class="furima-filter-chip {{ request('category_id') == $cat->id ? 'active' : '' }}
                          {{ $i >= 8 ? 'hidden sm:inline-flex' : '' }}"
                   @if($i >= 8) x-show="expanded" x-cloak @endif>
                    {{ $cat->name }}
                </a>
            @endforeach

            {{-- "もっと見る" ボタン（8件以上 & スマホのみ）--}}
            @if($categories->count() > 8)
                <button type="button"
                        class="furima-filter-chip sm:hidden shrink-0"
                        @click="expanded = !expanded"
                        x-text="expanded ? '閉じる ▲' : 'もっと見る ▼'">
                </button>
            @endif
        </div>
    </div>
</div>

{{-- ══════════════════════════════════════════════════════
     フィルターカード — 1枚の白いカードにまとめる
     巨大な独立検索バーではなく、コンパクトな絞り込み領域
══════════════════════════════════════════════════════════ --}}
<div class="bg-white border border-gray-200 rounded-xl shadow-sm p-4 mb-5"
     x-data="{ filterOpen: true }" x-init="filterOpen = window.innerWidth >= 768">

    {{-- スマホ: トグルヘッダー --}}
    <div class="flex items-center justify-between md:hidden mb-3"
         @click="filterOpen = !filterOpen" role="button">
        <span class="text-sm font-medium text-gray-700 flex items-center gap-1.5">
            <svg class="w-4 h-4 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                      d="M3 4h18M6 8h12M9 12h6M11 16h2"/>
            </svg>
            絞り込み
        </span>
        <svg class="w-4 h-4 text-gray-400 transition-transform duration-150"
             :class="filterOpen ? 'rotate-180' : ''"
             fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
        </svg>
    </div>

    <div x-show="filterOpen" x-transition x-cloak class="md:block">
        <form method="GET" action="{{ route('items.index') }}" x-data="tagInput()">
            <input type="hidden" name="category_id" value="{{ request('category_id') }}">

            {{-- 1段目: タグ / 価格（キーワードはヘッダー検索に一本化）--}}
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 mb-3">

                {{-- タグ --}}
                <div class="relative">
                    <label class="idx-filter-label">タグ</label>
                    <input type="text" name="tag" id="tag-input"
                           value="{{ request('tag') }}"
                           placeholder="# タグ名"
                           class="idx-filter-input"
                           autocomplete="off"
                           @input="suggest($event.target.value)"
                           @blur="hideSuggest()">
                    <ul x-show="suggestions.length > 0 && showSuggest" x-cloak
                        class="absolute z-30 w-full bg-white border border-gray-200 rounded-lg shadow-md mt-1 max-h-40 overflow-y-auto text-sm">
                        <template x-for="tag in suggestions" :key="tag">
                            <li @mousedown.prevent="selectTag(tag)"
                                class="px-3 py-2 hover:bg-red-50 cursor-pointer text-gray-700"
                                x-text="'# ' + tag"></li>
                        </template>
                    </ul>
                </div>

                {{-- 価格下限 --}}
                <div>
                    <label class="idx-filter-label">価格（下限）</label>
                    <input type="number" name="price_min"
                           value="{{ request('price_min') }}"
                           placeholder="¥ 0"
                           class="idx-filter-input" min="0">
                </div>

                {{-- 価格上限 --}}
                <div>
                    <label class="idx-filter-label">価格（上限）</label>
                    <input type="number" name="price_max"
                           value="{{ request('price_max') }}"
                           placeholder="¥ 上限なし"
                           class="idx-filter-input" min="0">
                </div>
            </div>

            {{-- 2段目: 並び替え / 売り切れ / ボタン群 --}}
            <div class="flex flex-wrap items-center gap-3">
                {{-- 並び替え --}}
                <select name="sort"
                        class="idx-filter-input w-auto pr-8 text-xs"
                        onchange="this.form.submit()">
                    <option value="newest"    {{ request('sort','newest')==='newest'     ? 'selected' : '' }}>新着順</option>
                    <option value="price_asc" {{ request('sort')==='price_asc'           ? 'selected' : '' }}>価格が安い順</option>
                    <option value="price_desc"{{ request('sort')==='price_desc'          ? 'selected' : '' }}>価格が高い順</option>
                    <option value="popular"   {{ request('sort')==='popular'             ? 'selected' : '' }}>人気順</option>
                </select>

                {{-- 売り切れチェック --}}
                <label class="flex items-center gap-1.5 cursor-pointer select-none">
                    <input type="checkbox" name="show_sold" value="1"
                           {{ request('show_sold') ? 'checked' : '' }}
                           class="w-3.5 h-3.5 rounded text-red-500 border-gray-300">
                    <span class="text-xs text-gray-500">売り切れも表示</span>
                </label>

                {{-- 検索ボタン --}}
                <button type="submit"
                        class="bg-red-500 hover:bg-red-600 text-white px-4 py-1.5 rounded-md
                               text-xs font-bold transition">
                    検索
                </button>

                {{-- リセット（控えめなテキストリンク） --}}
                @if(request()->hasAny(['keyword','tag','price_min','price_max','sort','show_sold','category_id']))
                    <a href="{{ route('items.index') }}"
                       class="text-xs text-gray-400 hover:text-red-400 transition underline-offset-2 hover:underline">
                        条件をリセット
                    </a>
                @endif
            </div>
        </form>
    </div>
</div>

{{-- ══════════════════════════════════════════════════════
     人気タグ — 補助情報として小さく
══════════════════════════════════════════════════════════ --}}
@if($popularTags->count() > 0)
    <div class="flex flex-wrap items-center gap-1.5 mb-4">
        <span class="text-xs text-gray-400 mr-1">人気：</span>
        @foreach($popularTags->take(12) as $tag)
            <a href="{{ route('items.index', array_merge(request()->except(['tag','page']), ['tag' => $tag->name])) }}"
               class="tag-pill {{ request('tag') === $tag->name ? 'tag-pill-active' : '' }}">
                # {{ $tag->name }}
                @if(request('tag') !== $tag->name)
                    <span class="tag-pill-count">{{ $tag->items_count }}</span>
                @endif
            </a>
        @endforeach
    </div>
@endif

{{-- ══════════════════════════════════════════════════════
     件数 + アクティブフィルタータグ
══════════════════════════════════════════════════════════ --}}
<div class="flex items-center gap-2 mb-3 flex-wrap">
    <p class="text-xs text-gray-400">
        <span class="font-semibold text-gray-700 text-sm">{{ $items->total() }}</span> 件
    </p>
    @if(request('keyword'))
        <span class="inline-flex items-center gap-1 text-xs bg-gray-100 text-gray-600 px-2 py-0.5 rounded-full">
            「{{ e(request('keyword')) }}」
        </span>
    @endif
    @if(request('tag'))
        <span class="inline-flex items-center gap-1 text-xs bg-red-50 text-red-500 px-2 py-0.5 rounded-full">
            # {{ e(request('tag')) }}
        </span>
    @endif
    @if(request('category_id') && ($activeCat = $categories->firstWhere('id', request('category_id'))))
        <span class="inline-flex items-center gap-1 text-xs bg-gray-100 text-gray-600 px-2 py-0.5 rounded-full">
            {{ $activeCat->name }}
        </span>
    @endif
</div>

{{-- ══════════════════════════════════════════════════════
     あなたへのおすすめ（ログイン・閲覧履歴がある場合のみ）
══════════════════════════════════════════════════════════ --}}
@if(isset($recommendedItems) && $recommendedItems->count() > 0)
    <section class="mb-2">
        <h2 class="text-sm font-semibold text-gray-700 mb-1.5 flex items-center gap-1.5">
            <span class="w-1 h-4 bg-red-500 rounded-full inline-block"></span>
            あなたへのおすすめ
            <span class="text-xs font-normal text-gray-400">閲覧履歴をもとに</span>
        </h2>
        @php
            $heroClass = $recommendedItems->count() >= 3 ? 'furima-grid-hero' : 'furima-grid';
        @endphp
        <div class="{{ $heroClass }}">
            @foreach($recommendedItems as $item)
                <x-item-card :item="$item" pricePrefix="現在" />
            @endforeach
        </div>
        <div class="border-t border-gray-100 mt-2 mb-2"></div>
    </section>
@endif

{{-- ══════════════════════════════════════════════════════
     スケルトンローディング
══════════════════════════════════════════════════════════ --}}
<div id="skeleton-grid" class="furima-grid-main hidden">
    @for($s = 0; $s < 8; $s++)
        <div class="skeleton-card">
            <div class="skeleton-img"></div>
            <div class="px-2.5 pt-2 pb-2.5 space-y-1.5">
                <div class="skeleton-line w-2/5"></div>
                <div class="skeleton-line w-full"></div>
                <div class="skeleton-line w-3/5"></div>
            </div>
        </div>
    @endfor
</div>

{{-- ══════════════════════════════════════════════════════
     商品グリッド（無限スクロール）
══════════════════════════════════════════════════════════ --}}
@if($items->count() > 0)

    @if(isset($recommendedItems) && $recommendedItems->count() > 0)
        <h2 class="text-sm font-semibold text-gray-700 mb-3 flex items-center gap-1.5">
            <span class="w-1 h-4 bg-gray-300 rounded-full inline-block"></span>
            すべての商品
        </h2>
    @endif

    <div class="furima-grid-main" id="items-grid">
        @foreach($items as $item)
            <x-item-card :item="$item" />
        @endforeach
    </div>

    <div id="load-more-trigger" class="py-8 text-center text-gray-400 text-xs">
        @if($items->hasMorePages())
            <span id="loading-indicator" class="inline-flex items-center gap-2">
                <svg class="animate-spin h-3.5 w-3.5" xmlns="http://www.w3.org/2000/svg"
                     fill="none" viewBox="0 0 24 24">
                    <circle class="opacity-25" cx="12" cy="12" r="10"
                            stroke="currentColor" stroke-width="4"></circle>
                    <path class="opacity-75" fill="currentColor"
                          d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path>
                </svg>
                読み込み中...
            </span>
            <span id="next-url" class="hidden" data-url="{{ $items->nextPageUrl() }}"></span>
        @else
            <span class="text-gray-300">— すべて表示しました（{{ $items->total() }}件）—</span>
        @endif
    </div>

@else
    <div class="text-center py-20">
        <div class="inline-flex items-center justify-center w-16 h-16 rounded-full bg-gray-100 mb-4">
            <svg class="w-8 h-8 text-gray-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5"
                      d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
            </svg>
        </div>
        <p class="text-sm font-medium text-gray-500 mb-1">商品が見つかりませんでした</p>
        <p class="text-xs text-gray-400 mb-4">別の条件でお試しください</p>
        <a href="{{ route('items.index') }}"
           class="text-xs text-red-500 hover:text-red-600 underline underline-offset-2">
            すべての商品を見る
        </a>
    </div>
@endif

<script>
// 無限スクロール
(function() {
    let loading = false;
    const nextUrlEl = document.getElementById('next-url');
    if (!nextUrlEl) return;
    let nextUrl = nextUrlEl?.dataset?.url;

    const observer = new IntersectionObserver(async (entries) => {
        if (!entries[0].isIntersecting || loading || !nextUrl) return;
        loading = true;

        try {
            const res  = await fetch(nextUrl, { headers: { 'X-Requested-With': 'XMLHttpRequest' } });
            const html = await res.text();
            const doc  = new DOMParser().parseFromString(html, 'text/html');
            const grid = document.getElementById('items-grid');

            doc.querySelectorAll('#items-grid > a.furima-card').forEach(el => {
                grid.appendChild(el.cloneNode(true));
            });

            const nextEl = doc.getElementById('next-url');
            nextUrl = nextEl?.dataset?.url || null;

            if (!nextUrl) {
                document.getElementById('load-more-trigger').innerHTML =
                    '<span class="text-gray-300">— すべて表示しました —</span>';
            }
        } catch(e) {
            console.error(e);
        } finally {
            loading = false;
        }
    }, { rootMargin: '400px' });

    observer.observe(document.getElementById('load-more-trigger'));
})();

// タグサジェスト
function tagInput() {
    return {
        suggestions: [],
        showSuggest: false,
        suggest(q) {
            if (!q) { this.suggestions = []; return; }
            fetch(`/tags/search?q=${encodeURIComponent(q)}`)
                .then(r => r.json())
                .then(data => { this.suggestions = data; this.showSuggest = true; });
        },
        selectTag(tag) {
            document.getElementById('tag-input').value = tag;
            this.suggestions = [];
            this.showSuggest = false;
        },
        hideSuggest() { setTimeout(() => this.showSuggest = false, 150); }
    };
}
</script>

</x-app-layout>
