<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class UserPoint extends Model
{
    protected $fillable = ['user_id', 'amount', 'reason', 'reference_type', 'reference_id'];

    public function user() { return $this->belongsTo(User::class); }

    public function reference() { return $this->morphTo(); }
}
