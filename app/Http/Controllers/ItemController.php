<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreItemRequest;
use App\Http\Requests\UpdateItemRequest;
use App\Models\Category;
use App\Models\Item;
use App\Models\ItemImage;
use App\Models\ItemView;
use App\Models\Tag;
use App\Services\BannedWordService;
use App\Services\CacheService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

class ItemController extends Controller
{
    public function index(Request $request)
    {
        $sort = $request->input('sort', 'newest');

        $keyword = $request->input('keyword');

        // Scout（Meilisearch or collection）でキーワード検索、それ以外は通常クエリ
        if ($keyword) {
            $scoutResults = Item::search($keyword)
                ->where('is_draft', 0)
                ->where('is_banned', 0)
                ->when(!$request->boolean('show_sold'), fn($s) => $s->where('is_sold', 0))
                ->when($request->input('category_id'), fn($s, $id) => $s->where('category_id', (int) $id))
                ->when($request->integer('price_min'), fn($s, $v) => $s->where('price', '>=', $v))
                ->when($request->integer('price_max'), fn($s, $v) => $s->where('price', '<=', $v))
                ->paginate(20);

            // Scout 結果から Eloquent モデルを Eager Load 付きで再取得
            $ids   = $scoutResults->pluck('id')->all();
            $keyed = Item::with(['user', 'category'])
                ->withCount('favorites')
                ->whereIn('id', $ids)
                ->excludeBlockedUsers(Auth::user())
                ->get()
                ->keyBy('id');

            // ページネーションのメタ情報を維持したまま Eager Load 済みモデルに差し替え
            $items = $scoutResults->setCollection(
                collect($ids)->map(fn($id) => $keyed->get($id))->filter()->values()
            );
        } else {
            $query = Item::with(['user', 'category'])
                ->withCount('favorites')
                ->published()
                ->excludeBlockedUsers(Auth::user());

            if (!$request->boolean('show_sold')) {
                $query->where('is_sold', false);
            }

            $query->filterCategory($request->input('category_id'))
                ->filterTag($request->input('tag'))
                ->priceRange(
                    $request->integer('price_min') ?: null,
                    $request->integer('price_max') ?: null
                )
                ->sorted($sort);

            $items = $query->paginate(20)->withQueryString();
        }

        // 人気タグ（IDのみRedisキャッシュ → Eloquentは都度取得。失敗時フォールバック）
        $tagIds = CacheService::remember('popular_tag_ids', 600, function () {
            return Tag::withCount('items')->orderByDesc('items_count')->limit(20)->pluck('id')->all();
        });
        $popularTags = Tag::withCount('items')->whereIn('id', $tagIds)
            ->orderByDesc('items_count')->get();

        // パーソナライズおすすめ：閲覧履歴から上位カテゴリを抽出
        $recommendedItems = collect();
        if (Auth::check() && !$keyword) {
            $topCategoryIds = ItemView::where('item_views.user_id', Auth::id())
                ->where('item_views.viewed_at', '>=', now()->subDays(30))
                ->join('items', 'item_views.item_id', '=', 'items.id')
                ->whereNotNull('items.category_id')
                ->selectRaw('items.category_id, COUNT(*) as cnt')
                ->groupBy('items.category_id')
                ->orderByDesc('cnt')
                ->limit(3)
                ->pluck('items.category_id');

            if ($topCategoryIds->isNotEmpty()) {
                $viewedIds = ItemView::where('user_id', Auth::id())->pluck('item_id');
                $recommendedItems = Item::with(['user', 'category'])
                    ->withCount('favorites')
                    ->available()
                    ->whereIn('category_id', $topCategoryIds)
                    ->whereNotIn('id', $viewedIds)
                    ->excludeBlockedUsers(Auth::user())
                    ->inRandomOrder()
                    ->limit(8)
                    ->get();
            }
        }

        return view('items.index', compact('items', 'popularTags', 'recommendedItems'));
    }

    public function show(Item $item)
    {
        if ($item->is_draft && (!Auth::check() || Auth::id() !== $item->user_id)) {
            abort(404);
        }

        // ⑭ N+1解消: 必要なリレーションをまとめてeager load
        $item->load([
            'user',
            'category',
            'comments.user',
            'images',
            'purchase',
            'tags',
            'priceNegotiations.requester',
        ]);
        $item->loadCount('favorites');

        // 閲覧数を記録
        $item->recordView(Auth::id(), session()->getId());

        $isFavorited = $item->isFavoritedBy(Auth::user());
        $isPurchased = Auth::check() && $item->purchase?->user_id === Auth::id();
        $isOwner     = Auth::check() && Auth::id() === $item->user_id;

        // 出品者視点の未処理交渉
        $pendingNegotiation = $isOwner
            ? $item->priceNegotiations->firstWhere('status', 'pending')
            : null;

        // 購入者視点の自分の交渉
        $myNegotiation = (!$isOwner && Auth::check())
            ? $item->priceNegotiations->firstWhere('requester_id', Auth::id())
            : null;

        // ⑤ 類似商品（同カテゴリ・タグが被る商品）
        $tagIds = $item->tags->pluck('id');
        $similarItems = Item::available()
            ->where('id', '!=', $item->id)
            ->where(function ($q) use ($item, $tagIds) {
                $q->where('category_id', $item->category_id);
                if ($tagIds->isNotEmpty()) {
                    $q->orWhereHas('tags', fn($t) => $t->whereIn('tags.id', $tagIds));
                }
            })
            ->with('user')
            ->withCount('favorites')
            ->inRandomOrder()
            ->limit(6)
            ->get();

        return view('items.show', compact(
            'item', 'isFavorited', 'isPurchased', 'isOwner',
            'pendingNegotiation', 'myNegotiation', 'similarItems'
        ));
    }

    public function create(Request $request)
    {
        $conditions   = $this->conditions();
        $shippingFees = $this->shippingFees();
        $shippingDays = $this->shippingDays();

        // ⑨ 出品テンプレート：既存商品IDを指定すると内容をプレフィル
        $template = null;
        if ($request->filled('from')) {
            $template = Item::where('user_id', Auth::id())->find($request->integer('from'));
            $template?->load('tags');
        }

        return view('items.create', compact('conditions', 'shippingFees', 'shippingDays', 'template'));
    }

    public function store(StoreItemRequest $request)
    {
        // 禁止ワードチェック
        if ($hit = BannedWordService::validate($request->input('name',''), $request->input('description',''))) {
            return back()->withInput()->with('error', "「{$hit}」は出品できません。禁止ワードが含まれています。");
        }

        $data = $request->validated();
        $data['user_id']  = Auth::id();
        $data['is_draft'] = $request->has('is_draft');

        if ($request->hasFile('image')) {
            $data['image_path'] = $this->storeImage($request->file('image'), 'items');
        }

        $tagsRaw = $data['tags'] ?? '';
        unset($data['image'], $data['sub_images'], $data['tags']);

        $item = Item::create($data);

        $this->syncTags($item, $tagsRaw);

        if ($request->hasFile('sub_images')) {
            foreach ($request->file('sub_images') as $idx => $file) {
                ItemImage::create([
                    'item_id'    => $item->id,
                    'image_path' => $this->storeImage($file, 'items'),
                    'sort_order' => $idx,
                ]);
            }
        }

        // カテゴリキャッシュは変わらないが人気タグは更新

        return redirect()->route('items.show', $item)->with('success', '商品を出品しました。');
    }

    public function edit(Item $item)
    {
        $this->authorizeOwner($item);

        $conditions   = $this->conditions();
        $shippingFees = $this->shippingFees();
        $shippingDays = $this->shippingDays();
        $item->load('images', 'tags');

        return view('items.edit', compact('item', 'conditions', 'shippingFees', 'shippingDays'));
    }

    public function update(UpdateItemRequest $request, Item $item)
    {
        $this->authorizeOwner($item);

        $data = $request->validated();
        $data['is_draft'] = $request->has('is_draft');

        if ($request->hasFile('image')) {
            if ($item->image_path) {
                Storage::disk('public')->delete($item->image_path);
            }
            $data['image_path'] = $this->storeImage($request->file('image'), 'items');
        }

        // ⑦ 禁止ワードチェック（update でも必ず実行）
        if ($hit = BannedWordService::validate($request->input('name',''), $request->input('description',''))) {
            return back()->withInput()->with('error', "「{$hit}」は使用できません。禁止ワードが含まれています。");
        }

        $tagsRaw = $data['tags'] ?? '';
        unset($data['image'], $data['sub_images'], $data['tags']);

        $item->update($data);
        $this->syncTags($item, $tagsRaw);

        if ($request->hasFile('sub_images')) {
            foreach ($request->file('sub_images') as $idx => $file) {
                ItemImage::create([
                    'item_id'    => $item->id,
                    'image_path' => $this->storeImage($file, 'items'),
                    'sort_order' => $item->images()->count() + $idx,
                ]);
            }
        }


        return redirect()->route('items.show', $item)->with('success', '商品を更新しました。');
    }

    public function destroy(Item $item)
    {
        $this->authorizeOwner($item);

        if ($item->image_path) {
            Storage::disk('public')->delete($item->image_path);
        }
        foreach ($item->images as $img) {
            Storage::disk('public')->delete($img->image_path);
        }

        $item->delete(); // SoftDelete

        return redirect()->route('items.index')->with('success', '商品を削除しました。');
    }

    public function mypage(Request $request)
    {
        $user = Auth::user();
        $tab  = $request->input('tab', 'selling');

        // ⑭ N+1解消: withCount追加
        $sellingItems = Item::where('user_id', $user->id)
            ->published()->where('is_sold', false)
            ->withCount('favorites')->latest()->get();

        $soldItems = Item::where('user_id', $user->id)
            ->where('is_sold', true)
            ->withCount('favorites')->latest()->get();

        $draftItems = Item::where('user_id', $user->id)
            ->where('is_draft', true)
            ->latest()->get();

        $purchasedItems = Item::whereHas('purchase', fn($q) => $q->where('user_id', $user->id))
            ->with(['user', 'purchase.review'])
            ->withCount('favorites')->latest()->get();

        $favoriteItems = Item::whereHas('favorites', fn($q) => $q->where('user_id', $user->id))
            ->with('user')->withCount('favorites')->published()->latest()->get();

        // 最近見た商品（閲覧履歴）
        $recentItems = Item::whereHas('views', fn($q) => $q->where('user_id', $user->id))
            ->with('user')->withCount('favorites')->published()
            ->orderByDesc(
                \App\Models\ItemView::select('viewed_at')
                    ->whereColumn('item_id', 'items.id')
                    ->where('user_id', $user->id)
                    ->latest('viewed_at')->limit(1)
            )
            ->limit(12)->get();

        return view('items.mypage', compact(
            'user', 'tab', 'sellingItems', 'soldItems', 'draftItems',
            'purchasedItems', 'favoriteItems', 'recentItems'
        ));
    }

    /**
     * 画像保存：WebP変換 + EXIF除去
     *
     * GD / Imagick がある場合は Intervention Image で WebP に変換して保存。
     * ドライバー未インストール時は元ファイルをそのまま保存し、EXIF のみ除去。
     */
    private function storeImage($file, string $directory): string
    {
        // WebP 変換を試みる（GD or Imagick が必要）
        if ($this->canConvertWebp()) {
            return $this->storeAsWebp($file, $directory);
        }

        // フォールバック：元フォーマットで保存 + EXIF 除去
        $path = $file->store($directory, 'public');
        $fullPath = storage_path('app/public/' . $path);
        $this->stripExifJpeg($fullPath, $file->getMimeType());

        return $path;
    }

    private function canConvertWebp(): bool
    {
        return extension_loaded('gd') || extension_loaded('imagick');
    }

    private function storeAsWebp($file, string $directory): string
    {
        $filename  = \Illuminate\Support\Str::uuid() . '.webp';
        $storagePath = "public/{$directory}/{$filename}";
        $fullPath  = storage_path("app/{$storagePath}");

        \Illuminate\Support\Facades\Storage::makeDirectory("public/{$directory}");

        /** @var \Intervention\Image\Laravel\Facades\Image */
        $image = \Intervention\Image\Laravel\Facades\Image::read($file->getRealPath());

        // 長辺 1200px にリサイズ（アップスケールはしない）
        $image->scaleDown(1200, 1200);

        // WebP 品質 85 で保存（EXIF 自動除去は config/image.php の strip オプションで制御）
        $image->toWebp(85)->save($fullPath);

        return "{$directory}/{$filename}";
    }

    private function stripExifJpeg(string $filePath, string $mimeType): void
    {
        if (!in_array($mimeType, ['image/jpeg', 'image/jpg'])) return;

        $content = file_get_contents($filePath);
        if ($content === false) return;

        // EXIF (APP1 = FF E1) セグメントがなければ何もしない
        if (!str_contains(substr($content, 2, 64), "\xFF\xE1")) return;

        $soi  = substr($content, 0, 2);
        $rest = substr($content, 2);
        $out  = $soi;
        $i    = 0;
        $len  = strlen($rest);

        while ($i < $len - 1) {
            if ($rest[$i] !== "\xFF") { $out .= substr($rest, $i); break; }
            $marker = $rest[$i + 1];
            if ($marker === "\xDA") { $out .= substr($rest, $i); break; }
            if (in_array($marker, ["\xD8", "\xD9"])) { $out .= $rest[$i] . $rest[$i + 1]; $i += 2; continue; }
            if ($i + 3 >= $len) break;
            $segLen = (ord($rest[$i + 2]) << 8) | ord($rest[$i + 3]);
            // APP1 (FF E1) でデータが "Exif" ならスキップ
            if ($marker === "\xE1" && $i + 5 < $len && substr($rest, $i + 4, 4) === 'Exif') {
                $i += 2 + $segLen;
                continue;
            }
            $out .= substr($rest, $i, 2 + $segLen);
            $i   += 2 + $segLen;
        }

        file_put_contents($filePath, $out);
    }

    private function syncTags(Item $item, ?string $tagsRaw): void
    {
        if ($tagsRaw === null || trim($tagsRaw) === '') {
            $item->tags()->detach();
            return;
        }

        $tagNames = array_unique(array_filter(array_map('trim', explode(',', $tagsRaw))));
        $tagNames = array_slice($tagNames, 0, 10);

        $tagIds = collect($tagNames)->map(fn($name) => Tag::firstOrCreate(['name' => $name])->id);
        $item->tags()->sync($tagIds);
    }

    private function authorizeOwner(Item $item): void
    {
        if (Auth::id() !== $item->user_id) abort(403);
    }

    private function conditions(): array
    {
        return ['新品・未使用', '目立った傷や汚れなし', 'やや傷や汚れあり', '傷や汚れあり', '全体的に状態が悪い'];
    }

    private function shippingFees(): array
    {
        return ['送料込み（出品者負担）', '着払い（購入者負担）'];
    }

    private function shippingDays(): array
    {
        return ['1〜2日で発送', '2〜3日で発送', '4〜7日で発送'];
    }
}
