<?php

namespace App\Listeners;

use App\Models\LoginAttempt;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Failed;
use Illuminate\Http\Request;

class LogLoginAttempt
{
    public function __construct(private Request $request) {}

    public function handleLogin(Login $event): void
    {
        LoginAttempt::create([
            'email'        => $event->user->email,
            'ip_address'   => $this->request->ip(),
            'user_agent'   => $this->request->userAgent(),
            'successful'   => true,
            'user_id'      => $event->user->id,
            'attempted_at' => now(),
        ]);

        // 直近30日で他のIPから初回ログインなら通知
        $recentIps = LoginAttempt::where('user_id', $event->user->id)
            ->where('successful', true)
            ->where('attempted_at', '>=', now()->subDays(30))
            ->pluck('ip_address')
            ->unique();

        if ($recentIps->count() > 1 && !$recentIps->slice(0, -1)->contains($this->request->ip())) {
            \App\Models\Notification::create([
                'user_id' => $event->user->id,
                'type'    => 'new_device_login',
                'data'    => json_encode([
                    'ip'         => $this->request->ip(),
                    'user_agent' => substr($this->request->userAgent(), 0, 100),
                    'at'         => now()->toDateTimeString(),
                ]),
            ]);
        }
    }

    public function handleFailed(Failed $event): void
    {
        $ip = $this->request->ip();

        LoginAttempt::create([
            'email'        => $event->credentials['email'] ?? '',
            'ip_address'   => $ip,
            'user_agent'   => $this->request->userAgent(),
            'successful'   => false,
            'attempted_at' => now(),
        ]);

        // IPごとに15分間に10回以上失敗したらキャッシュでロック
        $failCount = LoginAttempt::where('ip_address', $ip)
            ->where('successful', false)
            ->where('attempted_at', '>=', now()->subMinutes(15))
            ->count();

        if ($failCount >= 10) {
            \Illuminate\Support\Facades\Cache::put("ip_locked_{$ip}", true, now()->addHour());
        }
    }

    /**
     * ログイン前にIPロックを確認するミドルウェア用ヘルパー
     */
    public static function isIpLocked(string $ip): bool
    {
        return (bool) \Illuminate\Support\Facades\Cache::get("ip_locked_{$ip}", false);
    }
}
