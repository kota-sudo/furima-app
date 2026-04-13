<?php

namespace App\Services;

class BannedWordService
{
    // 禁止ワードリスト（実運用では DB 管理推奨）
    private static array $words = [
        // 詐欺・違法系
        '振込', '銀行口座', '個人情報', '脱法', '覚醒剤', '大麻', '違法',
        // 出品禁止物（例）
        'コピー品', '偽物', '模造', 'レプリカ',
        // 連絡先誘導
        'LINE', 'メール', '電話番号', '@gmail', '@yahoo',
    ];

    public static function check(string $text): ?string
    {
        foreach (self::$words as $word) {
            if (mb_stripos($text, $word) !== false) {
                return $word;
            }
        }
        return null;
    }

    public static function validate(string ...$fields): ?string
    {
        foreach ($fields as $field) {
            if ($hit = self::check($field)) return $hit;
        }
        return null;
    }
}
