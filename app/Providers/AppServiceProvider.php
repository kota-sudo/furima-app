<?php

namespace App\Providers;

use App\Listeners\LogLoginAttempt;
use App\Models\Category;
use App\Models\Item;
use App\Observers\ItemObserver;
use Illuminate\Auth\Events\Failed;
use Illuminate\Auth\Events\Login;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Paginator::useTailwind();
        Item::observe(ItemObserver::class);

        // ログイン試行記録
        Event::listen(Login::class, [LogLoginAttempt::class, 'handleLogin']);
        Event::listen(Failed::class, [LogLoginAttempt::class, 'handleFailed']);

        // カテゴリをview全体で共有
        // NOTE: EloquentコレクションをDBキャッシュにシリアライズすると
        //       バージョン更新後に __PHP_Incomplete_Class になる問題があるため
        //       毎リクエスト取得する（8件なので問題なし）
        view()->composer('*', function ($view) {
            if (!$view->offsetExists('categories')) {
                try {
                    $categories = Category::all();
                } catch (\Exception $e) {
                    $categories = collect();
                }
                $view->with('categories', $categories);
            }
        });
    }
}
