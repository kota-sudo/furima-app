<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Coupon;
use App\Models\Item;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CartCouponTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;
    protected User $seller;
    protected Category $category;
    protected Item $item;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create();
        $this->seller = User::factory()->create();
        $this->category = Category::create(['name' => 'テスト']);
        $this->item = Item::create([
            'user_id' => $this->seller->id,
            'category_id' => $this->category->id,
            'name' => 'カートテスト商品',
            'description' => '説明',
            'price' => 5000,
            'condition' => '新品・未使用',
            'shipping_fee_burden' => '送料込み（出品者負担）',
            'is_draft' => false,
        ]);
    }

    /** カートに追加できる */
    public function test_user_can_add_to_cart(): void
    {
        $this->actingAs($this->user)
            ->post(route('cart.store', $this->item))
            ->assertRedirect();

        $this->assertDatabaseHas('cart_items', [
            'user_id' => $this->user->id,
            'item_id' => $this->item->id,
        ]);
    }

    /** カートから削除できる */
    public function test_user_can_remove_from_cart(): void
    {
        $this->user->cartItems()->create(['item_id' => $this->item->id]);

        $this->actingAs($this->user)
            ->delete(route('cart.destroy', $this->item))
            ->assertRedirect();

        $this->assertDatabaseMissing('cart_items', [
            'user_id' => $this->user->id,
            'item_id' => $this->item->id,
        ]);
    }

    /** 自分の商品はカートに追加できない */
    public function test_seller_cannot_add_own_item_to_cart(): void
    {
        $this->actingAs($this->seller)
            ->post(route('cart.store', $this->item))
            ->assertRedirect();

        $this->assertDatabaseMissing('cart_items', [
            'user_id' => $this->seller->id,
            'item_id' => $this->item->id,
        ]);
    }

    /** 有効なクーポンが検証できる */
    public function test_valid_coupon_can_be_validated(): void
    {
        $coupon = Coupon::create([
            'code' => 'TEST500',
            'name' => 'テスト500円OFF',
            'discount_type' => 'fixed',
            'discount_value' => 500,
            'min_amount' => 1000,
            'is_active' => true,
        ]);

        $this->actingAs($this->user)
            ->postJson(route('coupons.validate'), ['code' => 'TEST500', 'price' => 5000])
            ->assertOk()
            ->assertJson(['valid' => true, 'discount' => 500]);
    }

    /** 無効なクーポンコードはエラーになる */
    public function test_invalid_coupon_returns_error(): void
    {
        $this->actingAs($this->user)
            ->postJson(route('coupons.validate'), ['code' => 'INVALID', 'price' => 5000])
            ->assertStatus(422)
            ->assertJson(['valid' => false]);
    }

    /** 最低購入金額未満のクーポンはエラー */
    public function test_coupon_fails_below_min_amount(): void
    {
        Coupon::create([
            'code' => 'HIGHMIN',
            'name' => '高額クーポン',
            'discount_type' => 'fixed',
            'discount_value' => 1000,
            'min_amount' => 10000,
            'is_active' => true,
        ]);

        $this->actingAs($this->user)
            ->postJson(route('coupons.validate'), ['code' => 'HIGHMIN', 'price' => 5000])
            ->assertStatus(422);
    }
}
