<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// 毎日深夜に自動値下げ実行
Schedule::command('items:auto-discount')->dailyAt('02:00');

// 毎週月曜に未販売リマインド送信
Schedule::command('items:remind-unsold')->weekly()->mondays()->at('09:00');

// 1時間ごとに期限切れセールを終了
Schedule::command('items:end-sales')->hourly();
