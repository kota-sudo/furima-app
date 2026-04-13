<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ItemImage extends Model
{
    protected $fillable = ['item_id', 'image_path', 'sort_order'];

    public function item()
    {
        return $this->belongsTo(Item::class);
    }

    public function url(): string
    {
        return asset('storage/' . $this->image_path);
    }
}
