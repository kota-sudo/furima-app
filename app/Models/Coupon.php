<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Coupon extends Model
{
    protected $fillable = [
        'code', 'name', 'discount_type', 'discount_value',
        'min_amount', 'max_uses', 'used_count', 'expires_at', 'is_active',
    ];

    protected $casts = [
        'expires_at' => 'datetime',
        'is_active'  => 'boolean',
    ];

    public function uses() { return $this->hasMany(CouponUse::class); }

    public function isValid(): bool
    {
        if (!$this->is_active) return false;
        if ($this->expires_at && $this->expires_at->isPast()) return false;
        if ($this->max_uses !== null && $this->used_count >= $this->max_uses) return false;
        return true;
    }

    public function calcDiscount(int $price): int
    {
        if ($price < $this->min_amount) return 0;
        if ($this->discount_type === 'percentage') {
            return (int) floor($price * $this->discount_value / 100);
        }
        return min($this->discount_value, $price);
    }

    public function formattedDiscount(): string
    {
        return $this->discount_type === 'percentage'
            ? "{$this->discount_value}%OFF"
            : "¥" . number_format($this->discount_value) . "OFF";
    }
}
