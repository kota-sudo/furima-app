<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Contact extends Model
{
    protected $fillable = [
        'user_id',
        'name',
        'email',
        'category',
        'message',
        'replied_at',
    ];

    protected $casts = [
        'replied_at' => 'datetime',
    ];

    public static array $categories = [
        'purchase'  => '購入・支払いについて',
        'sell'      => '出品・販売について',
        'account'   => 'アカウントについて',
        'shipping'  => '配送・受け取りについて',
        'trouble'   => 'トラブル・返品について',
        'other'     => 'その他',
    ];
}
