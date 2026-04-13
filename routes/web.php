<?php

use App\Http\Controllers\ItemController;
use App\Http\Controllers\PurchaseController;
use App\Http\Controllers\CommentController;
use App\Http\Controllers\FavoriteController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\ReviewController;
use App\Http\Controllers\MessageController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\BlockController;
use App\Http\Controllers\ItemImageController;
use App\Http\Controllers\StripeController;
use App\Http\Controllers\TagController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\PriceNegotiationController;
use App\Http\Controllers\FollowController;
use App\Http\Controllers\CartController;
use App\Http\Controllers\CouponController;
use App\Http\Controllers\PointController;
use App\Http\Controllers\SalesController;
use App\Http\Controllers\TwoFactorController;
use App\Http\Controllers\AddressController;
use App\Http\Controllers\RankingController;
use App\Http\Controllers\OrderStatusController;
use App\Http\Controllers\PayoutController;
use App\Http\Controllers\NotificationSettingController;
use App\Http\Controllers\AiController;
use App\Http\Controllers\Admin\AdminController;
use App\Http\Controllers\CompareController;
use App\Http\Controllers\ContactController;
use Illuminate\Support\Facades\Route;

// ゲスト閲覧可
Route::get('/', [ItemController::class, 'index'])->name('items.index');
Route::get('/users/{user}', [ProfileController::class, 'show'])->name('profile.user');

// 認証必須
Route::middleware('auth')->group(function () {
    // マイページ
    Route::get('/dashboard', [ItemController::class, 'mypage'])->name('dashboard');

    // プロフィール
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    // ── メール認証必須ルート ────────────────────────────────────
    Route::middleware('verified')->group(function () {
        // 商品CRUD
        Route::get('/items/create', [ItemController::class, 'create'])->name('items.create');
        Route::post('/items', [ItemController::class, 'store'])->name('items.store');
        Route::get('/items/{item}/edit', [ItemController::class, 'edit'])->name('items.edit');
        Route::patch('/items/{item}', [ItemController::class, 'update'])->name('items.update');
        Route::delete('/items/{item}', [ItemController::class, 'destroy'])->name('items.destroy');

        // 購入フロー
        Route::get('/items/{item}/checkout', [PurchaseController::class, 'checkout'])->name('purchases.checkout');
        Route::post('/items/{item}/checkout', [PurchaseController::class, 'createSession'])->name('purchases.session');
        Route::get('/purchases/{purchase}', [PurchaseController::class, 'show'])->name('purchases.show');
    }); // end verified

    // Stripe
    Route::get('/stripe/success', [StripeController::class, 'success'])->name('stripe.success');
    Route::get('/stripe/cancel', [StripeController::class, 'cancel'])->name('stripe.cancel');

    // 画像管理
    Route::delete('/item-images/{image}', [ItemImageController::class, 'destroy'])->name('item-images.destroy');
    Route::post('/item-images/reorder', [ItemImageController::class, 'reorder'])->name('item-images.reorder');

    // タグ
    Route::get('/tags/search', [TagController::class, 'search'])->name('tags.search');

    // コメント（1分10件まで）
    Route::post('/items/{item}/comments', [CommentController::class, 'store'])
        ->middleware('throttle:10,1')
        ->name('comments.store');
    Route::delete('/comments/{comment}', [CommentController::class, 'destroy'])->name('comments.destroy');

    // お気に入り（1分30件まで）
    Route::post('/items/{item}/favorites', [FavoriteController::class, 'store'])
        ->middleware('throttle:30,1')
        ->name('favorites.store');
    Route::delete('/items/{item}/favorites', [FavoriteController::class, 'destroy'])
        ->middleware('throttle:30,1')
        ->name('favorites.destroy');

    // 通知
    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::patch('/notifications/{notification}/read', [NotificationController::class, 'markAsRead'])->name('notifications.read');
    Route::patch('/notifications/read-all', [NotificationController::class, 'markAllAsRead'])->name('notifications.read-all');

    // レビュー
    Route::get('/purchases/{purchase}/review', [ReviewController::class, 'create'])->name('reviews.create');
    Route::post('/purchases/{purchase}/review', [ReviewController::class, 'store'])->name('reviews.store');

    // メッセージ（1分20件まで）
    Route::get('/purchases/{purchase}/messages', [MessageController::class, 'show'])->name('messages.show');
    Route::post('/purchases/{purchase}/messages', [MessageController::class, 'store'])
        ->middleware('throttle:20,1')
        ->name('messages.store');

    // ブロック
    Route::post('/users/{user}/block', [BlockController::class, 'store'])->name('blocks.store');
    Route::delete('/users/{user}/block', [BlockController::class, 'destroy'])->name('blocks.destroy');

    // 通報（1分3回まで）
    Route::post('/reports', [ReportController::class, 'store'])
        ->middleware('throttle:3,1')
        ->name('reports.store');

    // 値下げ交渉
    Route::post('/items/{item}/negotiations', [PriceNegotiationController::class, 'store'])
        ->middleware('throttle:5,1')
        ->name('negotiations.store');
    Route::patch('/negotiations/{negotiation}/accept', [PriceNegotiationController::class, 'accept'])->name('negotiations.accept');
    Route::patch('/negotiations/{negotiation}/reject', [PriceNegotiationController::class, 'reject'])->name('negotiations.reject');

    // フォロー
    Route::post('/users/{user}/follow', [FollowController::class, 'store'])->name('follows.store');
    Route::delete('/users/{user}/follow', [FollowController::class, 'destroy'])->name('follows.destroy');
    Route::get('/feed', [FollowController::class, 'feed'])->name('feed');

    // カート
    Route::get('/cart', [CartController::class, 'index'])->name('cart.index');
    Route::post('/cart/{item}', [CartController::class, 'store'])->name('cart.store');
    Route::delete('/cart/{item}', [CartController::class, 'destroy'])->name('cart.destroy');
    Route::get('/cart/checkout', [CartController::class, 'checkout'])->name('cart.checkout');

    // クーポン検証（Ajax）
    Route::post('/coupons/validate', [CouponController::class, 'validate'])->name('coupons.validate');

    // ポイント履歴
    Route::get('/points', [PointController::class, 'index'])->name('points.index');

    // 売上ダッシュボード
    Route::get('/sales', [SalesController::class, 'index'])->name('sales.index');

    // 2段階認証
    Route::get('/two-factor', [TwoFactorController::class, 'show'])->name('two-factor.show');
    Route::post('/two-factor/enable', [TwoFactorController::class, 'enable'])->name('two-factor.enable');
    Route::post('/two-factor/confirm', [TwoFactorController::class, 'confirm'])->name('two-factor.confirm');
    Route::delete('/two-factor', [TwoFactorController::class, 'disable'])->name('two-factor.disable');

    // 注文ステータス
    Route::post('/purchases/{purchase}/ship',     [OrderStatusController::class, 'ship'])->name('orders.ship');
    Route::post('/purchases/{purchase}/receive',  [OrderStatusController::class, 'receive'])->name('orders.receive');
    Route::post('/purchases/{purchase}/complete', [OrderStatusController::class, 'complete'])->name('orders.complete');
    Route::post('/purchases/{purchase}/cancel',   [OrderStatusController::class, 'cancel'])->name('orders.cancel');

    // 振込申請（メール認証必須）
    Route::middleware('verified')->group(function () {
        Route::get('/payouts',        [PayoutController::class, 'index'])->name('payouts.index');
        Route::get('/payouts/create', [PayoutController::class, 'create'])->name('payouts.create');
        Route::post('/payouts',       [PayoutController::class, 'store'])->name('payouts.store');
    });

    // 通知設定
    Route::get('/notification-settings',   [NotificationSettingController::class, 'edit'])->name('notification-settings.edit');
    Route::post('/notification-settings',  [NotificationSettingController::class, 'update'])->name('notification-settings.update');

    // AI機能（1分5回まで：OpenAI コスト保護）
    Route::middleware('throttle:5,1')->group(function () {
        Route::post('/ai/description', [AiController::class, 'generateDescription'])->name('ai.description');
        Route::get('/ai/price',        [AiController::class, 'suggestPrice'])->name('ai.price');
        Route::post('/ai/category',    [AiController::class, 'suggestCategory'])->name('ai.category');
    });

    // 住所帳
    Route::get('/addresses', [AddressController::class, 'index'])->name('addresses.index');
    Route::get('/addresses/create', [AddressController::class, 'create'])->name('addresses.create');
    Route::post('/addresses', [AddressController::class, 'store'])->name('addresses.store');
    Route::get('/addresses/{address}/edit', [AddressController::class, 'edit'])->name('addresses.edit');
    Route::patch('/addresses/{address}', [AddressController::class, 'update'])->name('addresses.update');
    Route::delete('/addresses/{address}', [AddressController::class, 'destroy'])->name('addresses.destroy');
    Route::post('/addresses/{address}/default', [AddressController::class, 'setDefault'])->name('addresses.default');
});

// 商品詳細（ゲスト閲覧可）
Route::get('/items/{item}', [ItemController::class, 'show'])->name('items.show');

// ランキング（ゲスト閲覧可）
Route::get('/ranking', [RankingController::class, 'index'])->name('ranking.index');

// 商品比較（ゲスト可）
Route::get('/compare',                  [CompareController::class, 'index'])->name('compare.index');
Route::post('/compare/{item}',          [CompareController::class, 'add'])->name('compare.add');
Route::delete('/compare/{item}',        [CompareController::class, 'remove'])->name('compare.remove');
Route::delete('/compare',               [CompareController::class, 'clear'])->name('compare.clear');

// 管理者パネル
Route::middleware(['auth', 'admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/',                                  [AdminController::class, 'dashboard'])->name('dashboard');
    Route::get('/users',                             [AdminController::class, 'users'])->name('users');
    Route::post('/users/{user}/ban',                 [AdminController::class, 'banUser'])->name('users.ban');
    Route::post('/users/{user}/verify',              [AdminController::class, 'verifyUser'])->name('users.verify');
    Route::get('/items',                             [AdminController::class, 'items'])->name('items');
    Route::post('/items/{item}/ban',                 [AdminController::class, 'banItem'])->name('items.ban');
    Route::post('/items/{item}/unban',               [AdminController::class, 'unbanItem'])->name('items.unban');
    Route::get('/reports',                           [AdminController::class, 'reports'])->name('reports');
    Route::post('/reports/{report}/resolve',         [AdminController::class, 'resolveReport'])->name('reports.resolve');
    Route::get('/payouts',                           [AdminController::class, 'payouts'])->name('payouts');
    Route::post('/payouts/{payout}/approve',         [AdminController::class, 'approvePayout'])->name('payouts.approve');
    Route::post('/payouts/{payout}/reject',          [AdminController::class, 'rejectPayout'])->name('payouts.reject');
    Route::post('/payouts/{payout}/complete',        [AdminController::class, 'completePayout'])->name('payouts.complete');
    Route::get('/export/sales',                      [AdminController::class, 'exportSalesCsv'])->name('export.sales');
});

// お問い合わせ（ゲスト可・1分3回まで）
Route::get('/contact',  [ContactController::class, 'index'])->name('contact.index');
Route::post('/contact', [ContactController::class, 'store'])->name('contact.store')
    ->middleware('throttle:3,1');

// Stripe Webhook（CSRF除外）
Route::post('/stripe/webhook', [StripeController::class, 'webhook'])->name('stripe.webhook');

require __DIR__.'/auth.php';
