<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class NotificationSetting extends Model
{
    protected $fillable = ['user_id','type','in_app','email'];
    protected $casts    = ['in_app' => 'boolean', 'email' => 'boolean'];

    public function user() { return $this->belongsTo(User::class); }

    public static $types = [
        'comment'          => 'コメント',
        'favorite'         => 'いいね',
        'price_drop'       => 'いいね商品の値下げ',
        'follow'           => 'フォロー',
        'negotiation'      => '値下げ交渉',
        'order_status'     => '注文ステータス変更',
        'new_device_login' => '新デバイスログイン',
        'unsold_reminder'  => '未販売リマインド',
    ];

    /**
     * ユーザーの通知設定を取得（未設定はデフォルト値で補完）
     */
    public static function getForUser(User $user): array
    {
        $saved = $user->notificationSettings()->pluck(null, 'type');
        $result = [];
        foreach (self::$types as $type => $label) {
            $result[$type] = $saved->get($type) ?? (object)[
                'in_app' => true,
                'email'  => false,
            ];
        }
        return $result;
    }

    /**
     * ユーザーがその通知タイプのin_app通知を受け取るか
     */
    public static function allowsInApp(User $user, string $type): bool
    {
        $setting = $user->notificationSettings()->where('type', $type)->first();
        return $setting ? $setting->in_app : true; // デフォルトON
    }
}
