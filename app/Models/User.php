<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable, HasApiTokens;

    protected $fillable = [
        'name', 'email', 'password',
        'profile_image', 'profile_text',
        'two_factor_secret', 'two_factor_enabled', 'two_factor_recovery_codes',
        'is_admin', 'is_verified_seller', 'verified_at', 'seller_balance',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at'    => 'datetime',
            'password'             => 'hashed',
            'two_factor_enabled'   => 'boolean',
            'is_admin'             => 'boolean',
            'is_verified_seller'   => 'boolean',
            'verified_at'          => 'datetime',
            'seller_balance'       => 'integer',
        ];
    }

    public function items()
    {
        return $this->hasMany(Item::class);
    }

    public function purchases()
    {
        return $this->hasMany(Purchase::class);
    }

    public function comments()
    {
        return $this->hasMany(Comment::class);
    }

    public function favorites()
    {
        return $this->hasMany(Favorite::class);
    }

    public function notifications()
    {
        return $this->hasMany(Notification::class);
    }

    public function reviewsGiven()
    {
        return $this->hasMany(Review::class, 'reviewer_id');
    }

    public function reviewsReceived()
    {
        return $this->hasManyThrough(Review::class, Purchase::class, 'user_id', 'purchase_id')
            ->join('items', 'purchases.item_id', '=', 'items.id')
            ->where('items.user_id', $this->id);
    }

    public function blockings()
    {
        return $this->hasMany(Block::class, 'blocker_id');
    }

    public function blockedUsers()
    {
        return $this->belongsToMany(User::class, 'blocks', 'blocker_id', 'blocked_id');
    }

    public function profileImageUrl(): string
    {
        if ($this->profile_image) {
            return asset('storage/' . $this->profile_image);
        }
        return asset('images/default-avatar.svg');
    }

    public function unreadNotificationsCount(): int
    {
        return $this->notifications()->whereNull('read_at')->count();
    }

    // フォロー
    public function followings()
    {
        return $this->belongsToMany(User::class, 'follows', 'follower_id', 'followed_id')
            ->withTimestamps();
    }

    public function followers()
    {
        return $this->belongsToMany(User::class, 'follows', 'followed_id', 'follower_id')
            ->withTimestamps();
    }

    public function isFollowing(User $user): bool
    {
        return $this->followings()->where('followed_id', $user->id)->exists();
    }

    // ポイント
    public function points()
    {
        return $this->hasMany(UserPoint::class);
    }

    public function pointBalance(): int
    {
        return (int) $this->points()->sum('amount');
    }

    public function addPoints(int $amount, string $reason, $reference = null): void
    {
        $this->points()->create([
            'amount'         => $amount,
            'reason'         => $reason,
            'reference_type' => $reference ? get_class($reference) : null,
            'reference_id'   => $reference?->id,
        ]);
    }

    // 通知設定
    public function notificationSettings()
    {
        return $this->hasMany(NotificationSetting::class);
    }

    // 振込申請
    public function payoutRequests()
    {
        return $this->hasMany(PayoutRequest::class)->latest();
    }

    // 住所帳
    public function addresses()
    {
        return $this->hasMany(Address::class);
    }

    public function defaultAddress(): ?Address
    {
        return $this->addresses()->where('is_default', true)->first()
            ?? $this->addresses()->latest()->first();
    }

    // カート
    public function cartItems()
    {
        return $this->hasMany(CartItem::class);
    }

    public function cartCount(): int
    {
        return $this->cartItems()->count();
    }

    public function averageRating(): float
    {
        $reviews = Review::whereHas('purchase.item', function ($q) {
            $q->where('user_id', $this->id);
        })->get();

        return $reviews->count() > 0 ? round($reviews->avg('rating'), 1) : 0;
    }
}
