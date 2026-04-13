<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Item;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ItemTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;
    protected Category $category;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create();
        $this->category = Category::create(['name' => 'テスト']);
    }

    /** 商品一覧が表示される */
    public function test_item_index_is_accessible(): void
    {
        Item::create([
            'user_id' => $this->user->id,
            'category_id' => $this->category->id,
            'name' => 'テスト商品',
            'description' => 'テスト説明',
            'price' => 1000,
            'condition' => '新品・未使用',
            'shipping_fee_burden' => '送料込み（出品者負担）',
            'is_sold' => false,
            'is_draft' => false,
        ]);

        $response = $this->get('/');
        $response->assertStatus(200);
        $response->assertSee('テスト商品');
    }

    /** 未ログインでは出品画面にアクセスできない */
    public function test_create_requires_auth(): void
    {
        $this->get(route('items.create'))->assertRedirect(route('login'));
    }

    /** 商品の出品ができる */
    public function test_user_can_create_item(): void
    {
        $this->actingAs($this->user);

        $response = $this->post(route('items.store'), [
            'name'                => '新しい商品',
            'description'         => '説明文です',
            'price'               => 3000,
            'category_id'         => (string) $this->category->id,
            'condition'           => '新品・未使用',
            'shipping_fee_burden' => '送料込み（出品者負担）',
            'shipping_days'       => '1〜2日で発送',
            'shipping_area'       => '全国',
        ]);

        $this->assertDatabaseHas('items', ['name' => '新しい商品', 'user_id' => $this->user->id]);
        $response->assertRedirect();
    }

    /** 商品詳細が表示される */
    public function test_item_show_is_accessible(): void
    {
        $item = Item::create([
            'user_id' => $this->user->id,
            'category_id' => $this->category->id,
            'name' => '詳細テスト',
            'description' => '説明',
            'price' => 500,
            'condition' => '新品・未使用',
            'shipping_fee_burden' => '送料込み（出品者負担）',
            'is_sold' => false,
            'is_draft' => false,
        ]);

        $this->get(route('items.show', $item))->assertStatus(200)->assertSee('詳細テスト');
    }

    /** 下書き商品はオーナー以外に表示されない */
    public function test_draft_item_hidden_from_others(): void
    {
        $item = Item::create([
            'user_id' => $this->user->id,
            'category_id' => $this->category->id,
            'name' => '下書き商品',
            'description' => '説明',
            'price' => 500,
            'condition' => '新品・未使用',
            'shipping_fee_burden' => '送料込み（出品者負担）',
            'is_draft' => true,
        ]);

        $other = User::factory()->create();
        $this->actingAs($other)->get(route('items.show', $item))->assertStatus(404);
    }

    /** 他人の商品は編集できない */
    public function test_user_cannot_edit_others_item(): void
    {
        $item = Item::create([
            'user_id' => $this->user->id,
            'category_id' => $this->category->id,
            'name' => '他人の商品',
            'description' => '説明',
            'price' => 500,
            'condition' => '新品・未使用',
            'shipping_fee_burden' => '送料込み（出品者負担）',
            'is_draft' => false,
        ]);

        $other = User::factory()->create();
        $this->actingAs($other)
            ->patch(route('items.update', $item), ['name' => '書き換え'])
            ->assertStatus(403);
    }

    /** 値下げObserverが発火する */
    public function test_price_drop_triggers_notification(): void
    {
        $buyer = User::factory()->create();
        $item = Item::create([
            'user_id' => $this->user->id,
            'category_id' => $this->category->id,
            'name' => '価格テスト',
            'description' => '説明',
            'price' => 5000,
            'condition' => '新品・未使用',
            'shipping_fee_burden' => '送料込み（出品者負担）',
            'is_draft' => false,
        ]);

        // いいねを追加
        $item->favorites()->create(['user_id' => $buyer->id]);

        // 価格を下げる
        $this->actingAs($this->user)
            ->patch(route('items.update', $item), [
                'name'                => $item->name,
                'description'         => $item->description,
                'price'               => 4000,
                'category_id'         => (string) $this->category->id,
                'condition'           => $item->condition,
                'shipping_fee_burden' => $item->shipping_fee_burden,
            ]);

        $this->assertDatabaseHas('notifications', [
            'user_id' => $buyer->id,
            'type' => 'price_drop',
        ]);
    }
}
