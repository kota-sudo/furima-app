<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Review extends Model
{
    protected $fillable = ['purchase_id', 'reviewer_id', 'rating', 'body'];

    public function purchase()
    {
        return $this->belongsTo(Purchase::class);
    }

    public function reviewer()
    {
        return $this->belongsTo(User::class, 'reviewer_id');
    }
}
