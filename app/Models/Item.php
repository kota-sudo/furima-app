<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletes;
use Laravel\Scout\Searchable;

class Item extends Model
{
    use SoftDeletes, Searchable;

    /**
     * Scout 全文検索インデックスの内容を定義。
     * Meilisearch / algolia に送るフィールドのみ含める。
     */
    public function toSearchableArray(): array
    {
        return [
            'id'          => $this->id,
            'name'        => $this->name,
            'description' => $this->description,
            'condition'   => $this->condition,
            'price'       => $this->price,
            'category_id' => $this->category_id,
            'is_sold'     => (int) $this->is_sold,
            'is_draft'    => (int) $this->is_draft,
            'is_banned'   => (int) $this->is_banned,
            'created_at'  => $this->created_at?->timestamp,
        ];
    }

    /**
     * Scout がインデックス対象とするか判定。
     * 下書き・BAN済み・売切れは除外。
     */
    public function shouldBeSearchable(): bool
    {
        return !$this->is_draft && !$this->is_banned;
    }
    protected $fillable = [
        'user_id', 'category_id', 'name', 'description', 'price',
        'condition', 'shipping_fee_burden', 'shipping_area', 'shipping_days',
        'image_path', 'is_sold', 'is_draft',
        'stock_quantity', 'sold_quantity',
        'auto_discount_days', 'auto_discount_percent', 'auto_discounted',
        'sale_price', 'sale_start_at', 'sale_end_at', 'is_banned',
    ];

    protected $casts = [
        'is_sold'         => 'boolean',
        'is_draft'        => 'boolean',
        'is_banned'       => 'boolean',
        'auto_discounted' => 'boolean',
        'sale_start_at'   => 'datetime',
        'sale_end_at'     => 'datetime',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function category()
    {
        return $this->belongsTo(Category::class);
    }

    public function images()
    {
        return $this->hasMany(ItemImage::class)->orderBy('sort_order');
    }

    public function purchase()
    {
        return $this->hasOne(Purchase::class);
    }

    public function comments()
    {
        return $this->hasMany(Comment::class)->latest();
    }

    public function favorites()
    {
        return $this->hasMany(Favorite::class);
    }

    public function tags()
    {
        return $this->belongsToMany(Tag::class, 'item_tag');
    }

    public function priceNegotiations()
    {
        return $this->hasMany(PriceNegotiation::class)->latest();
    }

    public function views()
    {
        return $this->hasMany(ItemView::class);
    }

    public function reports()
    {
        return $this->morphMany(Report::class, 'reportable');
    }

    public function recordView(?int $userId, string $sessionId): void
    {
        // 同一セッション+同一商品は24時間以内の重複をカウントしない
        $exists = $this->views()
            ->where('session_id', $sessionId)
            ->where('viewed_at', '>=', now()->subDay())
            ->exists();

        if (!$exists) {
            // DBリセット後に「セッション上はログイン中」だが user が存在しないケースがある。
            // その場合は外部キー制約で失敗するので、閲覧履歴はゲスト扱い（user_id null）にする。
            if ($userId !== null && !User::whereKey($userId)->exists()) {
                $userId = null;
            }

            $this->views()->create([
                'user_id'    => $userId,
                'session_id' => $sessionId,
                'viewed_at'  => now(),
            ]);
        }
    }

    public function isFavoritedBy(?User $user): bool
    {
        if (!$user) return false;
        return $this->favorites()->where('user_id', $user->id)->exists();
    }

    public function mainImageUrl(): string
    {
        if ($this->image_path) {
            return asset('storage/' . $this->image_path);
        }
        return asset('images/no-image.svg');
    }

    /** セール中かどうか */
    public function isOnSale(): bool
    {
        if (!$this->sale_price || !$this->sale_start_at || !$this->sale_end_at) return false;
        return now()->between($this->sale_start_at, $this->sale_end_at);
    }

    /** 現在の有効価格（セール価格 or 通常価格） */
    public function currentPrice(): int
    {
        return $this->isOnSale() ? $this->sale_price : $this->price;
    }

    public function formattedPrice(): string
    {
        return '¥' . number_format($this->currentPrice());
    }

    // Scopes
    public function scopePublished(Builder $query): Builder
    {
        return $query->where('is_draft', false);
    }

    public function scopeAvailable(Builder $query): Builder
    {
        return $query->where('is_sold', false)->where('is_draft', false)->where('is_banned', false);
    }

    public function scopeSearch(Builder $query, ?string $keyword): Builder
    {
        if ($keyword) {
            // FULLTEXTインデックスを使った全文検索（短い語はLIKEにフォールバック）
            if (mb_strlen($keyword) >= 2) {
                $query->whereRaw(
                    'MATCH(name, description) AGAINST(? IN BOOLEAN MODE)',
                    ['+' . implode('* +', preg_split('/[\s　]+/u', trim($keyword))) . '*']
                );
            } else {
                $query->where(function ($q) use ($keyword) {
                    $q->where('name', 'like', "%{$keyword}%")
                      ->orWhere('description', 'like', "%{$keyword}%");
                });
            }
        }
        return $query;
    }

    public function scopeFilterTag(Builder $query, ?string $tagName): Builder
    {
        if ($tagName) {
            $query->whereHas('tags', fn($q) => $q->where('name', $tagName));
        }
        return $query;
    }

    public function scopeSorted(Builder $query, ?string $sort): Builder
    {
        return match ($sort) {
            'price_asc'  => $query->orderBy('price', 'asc'),
            'price_desc' => $query->orderBy('price', 'desc'),
            'popular'    => $query->withCount('favorites')->orderBy('favorites_count', 'desc'),
            default      => $query->latest(),
        };
    }

    public function scopeFilterCategory(Builder $query, ?string $categoryId): Builder
    {
        if ($categoryId) {
            $query->where('category_id', $categoryId);
        }
        return $query;
    }

    public function scopePriceRange(Builder $query, ?int $min, ?int $max): Builder
    {
        if ($min !== null) {
            $query->where('price', '>=', $min);
        }
        if ($max !== null) {
            $query->where('price', '<=', $max);
        }
        return $query;
    }

    public function scopeExcludeBlockedUsers(Builder $query, ?User $user): Builder
    {
        if ($user) {
            $blockedIds = $user->blockedUsers()->pluck('users.id');
            if ($blockedIds->isNotEmpty()) {
                $query->whereNotIn('user_id', $blockedIds);
            }
        }
        return $query;
    }
}
