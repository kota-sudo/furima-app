<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PriceNegotiation extends Model
{
    protected $fillable = ['item_id', 'requester_id', 'requested_price', 'status'];

    public function item()
    {
        return $this->belongsTo(Item::class);
    }

    public function requester()
    {
        return $this->belongsTo(User::class, 'requester_id');
    }

    public function isPending(): bool
    {
        return $this->status === 'pending';
    }

    public function formattedPrice(): string
    {
        return '¥' . number_format($this->requested_price);
    }
}
