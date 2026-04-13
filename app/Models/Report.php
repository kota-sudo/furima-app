<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Report extends Model
{
    protected $fillable = ['reporter_id', 'reason', 'body', 'status'];

    public static array $reasons = [
        'prohibited'  => '禁止されている商品',
        'fraud'       => '詐欺・偽物',
        'harassment'  => '迷惑行為・嫌がらせ',
        'spam'        => 'スパム',
        'other'       => 'その他',
    ];

    public function reporter()
    {
        return $this->belongsTo(User::class, 'reporter_id');
    }

    public function reportable()
    {
        return $this->morphTo();
    }
}
