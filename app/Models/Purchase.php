<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Purchase extends Model
{
    protected $fillable = [
        'user_id', 'item_id',
        'stripe_session_id', 'stripe_payment_intent', 'payment_status',
        'recipient_name', 'postal_code', 'prefecture', 'address', 'address2',
        'order_status', 'tracking_number', 'shipping_carrier',
        'shipped_at', 'delivered_at', 'completed_at', 'cancelled_at', 'cancel_reason',
        'commission_rate', 'commission_amount', 'net_amount',
    ];

    protected $casts = [
        'shipped_at'   => 'datetime',
        'delivered_at' => 'datetime',
        'completed_at' => 'datetime',
        'cancelled_at' => 'datetime',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function item()
    {
        return $this->belongsTo(Item::class);
    }

    public function review()
    {
        return $this->hasOne(Review::class);
    }

    public function messages()
    {
        return $this->hasMany(Message::class)->oldest();
    }

    public function isPaid(): bool { return $this->payment_status === 'paid'; }

    public function orderStatusLabel(): string
    {
        return match($this->order_status ?? 'paid') {
            'paid'      => '支払い済み',
            'shipped'   => '発送済み',
            'delivered' => '受取確認待ち',
            'completed' => '取引完了',
            'cancelled' => 'キャンセル',
            default     => '支払い済み',
        };
    }

    public function orderStatusColor(): string
    {
        return match($this->order_status ?? 'paid') {
            'paid'      => 'blue',
            'shipped'   => 'purple',
            'delivered' => 'orange',
            'completed' => 'green',
            'cancelled' => 'red',
            default     => 'gray',
        };
    }

    public function fullAddress(): string
    {
        return implode(' ', array_filter([
            $this->postal_code ? '〒' . $this->postal_code : null,
            $this->prefecture,
            $this->address,
            $this->address2,
        ]));
    }
}
