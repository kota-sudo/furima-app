<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;

/**
 * Redis 接続失敗時に database キャッシュへ自動フォールバックするキャッシュラッパー。
 * ローカル開発で Redis が起動していなくても安全に動作する。
 */
class CacheService
{
    public static function remember(string $key, int $ttlSeconds, callable $callback): mixed
    {
        try {
            return Cache::store('redis')->remember($key, $ttlSeconds, $callback);
        } catch (\Throwable) {
            // Redis 未起動 / 接続失敗時は DB キャッシュにフォールバック
            try {
                return Cache::store('database')->remember($key, $ttlSeconds, $callback);
            } catch (\Throwable) {
                // DB キャッシュも失敗した場合はコールバックを直接実行
                return $callback();
            }
        }
    }

    public static function forget(string $key): void
    {
        try {
            Cache::store('redis')->forget($key);
        } catch (\Throwable) {}
        try {
            Cache::store('database')->forget($key);
        } catch (\Throwable) {}
    }
}
