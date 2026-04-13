<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CouponUse extends Model
{
    protected $fillable = ['coupon_id', 'user_id', 'purchase_id'];

    public function coupon() { return $this->belongsTo(Coupon::class); }
    public function user()   { return $this->belongsTo(User::class); }
    public function purchase() { return $this->belongsTo(Purchase::class); }
}
