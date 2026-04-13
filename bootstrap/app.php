<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        channels: __DIR__.'/../routes/channels.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $except = ['stripe/webhook'];
        // テスト環境ではCSRF検証をスキップ
        if (env('APP_ENV') === 'testing') {
            $except[] = '*';
        }
        $middleware->validateCsrfTokens(except: $except);

        // ミドルウェアのエイリアス登録
        $middleware->alias([
            'ip.lock' => \App\Http\Middleware\CheckIpLock::class,
            'admin'   => \App\Http\Middleware\AdminMiddleware::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
