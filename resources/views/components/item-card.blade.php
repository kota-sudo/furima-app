@props(['item', 'pricePrefix' => ''])

@php
    $isNew  = $item->created_at?->gt(now()->subDay()) && !$item->is_sold;
    $isHot  = !$item->is_sold && ($item->favorites_count ?? $item->favorites->count()) >= 5;
    // Priority: SOLD > HOT > NEW
    if ($item->is_sold)   { $ribbon = 'sold'; $ribbonLabel = 'SOLD'; }
    elseif ($isHot)       { $ribbon = 'hot';  $ribbonLabel = 'HOT';  }
    elseif ($isNew)       { $ribbon = 'new';  $ribbonLabel = 'NEW';  }
    else                  { $ribbon = null;   $ribbonLabel = '';      }
    $favCount = $item->favorites_count ?? $item->favorites->count();
@endphp

<a href="{{ route('items.show', $item) }}" class="furima-card block">

    {{-- ── 画像エリア ── --}}
    <div class="furima-card-img-wrap">
        <img src="{{ $item->mainImageUrl() }}"
             alt="{{ $item->name }}"
             class="furima-card-img"
             loading="lazy">

        {{-- SOLD ディム --}}
        @if($item->is_sold)
            <div class="furima-card-sold-overlay"></div>
        @endif

        {{-- リボンバッジ（SOLD/HOT/NEW）--}}
        @if($ribbon)
            <div class="furima-ribbon-wrap">
                <div class="furima-ribbon furima-ribbon-{{ $ribbon }}">{{ $ribbonLabel }}</div>
            </div>
        @endif

        {{-- 下書きバッジ --}}
        @if($item->is_draft && !$ribbon)
            <span class="absolute top-1.5 left-1.5 bg-gray-600 text-white text-[9px] font-bold px-1.5 py-0.5 rounded-sm z-10">下書き</span>
        @endif

        {{-- SALE バッジ --}}
        @if($item->isOnSale() && !$item->is_sold)
            <span class="absolute top-1.5 left-10 bg-yellow-400 text-yellow-900 text-[9px] font-bold px-1.5 py-0.5 rounded-sm z-10">SALE</span>
        @endif

        {{-- 価格オーバーレイ --}}
        @unless($item->is_sold)
            <div class="furima-card-price-overlay">
                @if($pricePrefix)<span class="furima-price-prefix">{{ $pricePrefix }}</span>@endif{{ $item->formattedPrice() }}
            </div>
        @endunless

        {{-- ハートボタン --}}
        <div class="furima-card-heart"
             x-data="heartBtn({{ $item->id }}, {{ $favCount }})"
             @click.prevent.stop="toggle()">
            <svg class="w-3.5 h-3.5 transition-colors"
                 :fill="liked ? '#ef4444' : 'none'"
                 :stroke="liked ? '#ef4444' : '#9ca3af'"
                 viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                      d="M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5
                         4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z"/>
            </svg>
        </div>
    </div>

    {{-- ── テキストエリア ── --}}
    <div class="furima-card-body">
        <p class="furima-card-name">{{ $item->name }}</p>
        @if($item->is_sold)
            <p class="text-[10px] text-gray-400 mt-0.5">売り切れ</p>
        @endif
    </div>

</a>
