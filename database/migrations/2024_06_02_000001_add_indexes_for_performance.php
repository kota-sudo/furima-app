<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * パフォーマンス改善用インデックス追加
 * - items: 一覧・検索・絞り込みで頻繁にフィルターされる列
 * - purchases: マイページ・注文管理で使う列
 * - notifications: ユーザー通知取得で使う列
 */
return new class extends Migration
{
    public function up(): void
    {
        // items テーブル
        Schema::table('items', function (Blueprint $table) {
            // トップページ: 非下書き・非BAN・未売切れの公開商品フィルター
            if (!$this->hasIndex('items', 'items_is_draft_is_sold_is_banned_index')) {
                $table->index(['is_draft', 'is_sold', 'is_banned'], 'items_is_draft_is_sold_is_banned_index');
            }
            // カテゴリ絞り込み（よく使う）
            if (!$this->hasIndex('items', 'items_category_id_index')) {
                $table->index('category_id', 'items_category_id_index');
            }
            // 新着順ソート
            if (!$this->hasIndex('items', 'items_created_at_index')) {
                $table->index('created_at', 'items_created_at_index');
            }
            // 価格ソート・範囲絞り込み
            if (!$this->hasIndex('items', 'items_price_index')) {
                $table->index('price', 'items_price_index');
            }
            // 出品者マイページ
            if (!$this->hasIndex('items', 'items_user_id_is_draft_index')) {
                $table->index(['user_id', 'is_draft'], 'items_user_id_is_draft_index');
            }
            // セール中商品の抽出
            if (!$this->hasIndex('items', 'items_sale_end_at_index')) {
                $table->index('sale_end_at', 'items_sale_end_at_index');
            }
        });

        // purchases テーブル
        Schema::table('purchases', function (Blueprint $table) {
            // 購入者のマイページ取引一覧
            if (!$this->hasIndex('purchases', 'purchases_user_id_order_status_index')) {
                $table->index(['user_id', 'order_status'], 'purchases_user_id_order_status_index');
            }
            // 管理者パネルの注文状態フィルター
            if (!$this->hasIndex('purchases', 'purchases_order_status_index')) {
                $table->index('order_status', 'purchases_order_status_index');
            }
        });

        // notifications テーブル（カスタム構造: user_id カラム）
        Schema::table('notifications', function (Blueprint $table) {
            if (!$this->hasIndex('notifications', 'notifications_user_id_read_at_index')) {
                $table->index(['user_id', 'read_at'], 'notifications_user_id_read_at_index');
            }
        });

        // item_views テーブル（ランキング集計）
        Schema::table('item_views', function (Blueprint $table) {
            if (!$this->hasIndex('item_views', 'item_views_item_id_viewed_at_index')) {
                $table->index(['item_id', 'viewed_at'], 'item_views_item_id_viewed_at_index');
            }
        });

        // favorites テーブル（人気順ソート）
        Schema::table('favorites', function (Blueprint $table) {
            if (!$this->hasIndex('favorites', 'favorites_item_id_index')) {
                $table->index('item_id', 'favorites_item_id_index');
            }
        });
    }

    public function down(): void
    {
        Schema::table('items', function (Blueprint $table) {
            $table->dropIndexIfExists('items_is_draft_is_sold_is_banned_index');
            $table->dropIndexIfExists('items_category_id_index');
            $table->dropIndexIfExists('items_created_at_index');
            $table->dropIndexIfExists('items_price_index');
            $table->dropIndexIfExists('items_user_id_is_draft_index');
            $table->dropIndexIfExists('items_sale_end_at_index');
        });
        Schema::table('purchases', function (Blueprint $table) {
            $table->dropIndexIfExists('purchases_user_id_order_status_index');
            $table->dropIndexIfExists('purchases_order_status_index');
        });
        Schema::table('notifications', function (Blueprint $table) {
            $table->dropIndexIfExists('notifications_user_id_read_at_index');
        });
        Schema::table('item_views', function (Blueprint $table) {
            $table->dropIndexIfExists('item_views_item_id_viewed_at_index');
        });
        Schema::table('favorites', function (Blueprint $table) {
            $table->dropIndexIfExists('favorites_item_id_index');
        });
    }

    private function hasIndex(string $table, string $indexName): bool
    {
        try {
            $indexes = \Illuminate\Support\Facades\DB::select(
                "SHOW INDEX FROM `{$table}` WHERE Key_name = ?",
                [$indexName]
            );
            return !empty($indexes);
        } catch (\Throwable) {
            return false;
        }
    }
};
