<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Item;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FavoriteFollowTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;
    protected User $other;
    protected Category $category;
    protected Item $item;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create();
        $this->other = User::factory()->create();
        $this->category = Category::create(['name' => 'テスト']);
        $this->item = Item::create([
            'user_id' => $this->other->id,
            'category_id' => $this->category->id,
            'name' => 'テスト商品',
            'description' => '説明',
            'price' => 1000,
            'condition' => '新品・未使用',
            'shipping_fee_burden' => '送料込み（出品者負担）',
            'is_draft' => false,
        ]);
    }

    /** いいねが追加できる */
    public function test_user_can_favorite_item(): void
    {
        $this->actingAs($this->user)
            ->post(route('favorites.store', $this->item))
            ->assertRedirect();

        $this->assertDatabaseHas('favorites', [
            'user_id' => $this->user->id,
            'item_id' => $this->item->id,
        ]);
    }

    /** いいねを解除できる */
    public function test_user_can_unfavorite_item(): void
    {
        $this->item->favorites()->create(['user_id' => $this->user->id]);

        $this->actingAs($this->user)
            ->delete(route('favorites.destroy', $this->item))
            ->assertRedirect();

        $this->assertDatabaseMissing('favorites', [
            'user_id' => $this->user->id,
            'item_id' => $this->item->id,
        ]);
    }

    /** フォローができる */
    public function test_user_can_follow_another_user(): void
    {
        $this->actingAs($this->user)
            ->post(route('follows.store', $this->other))
            ->assertRedirect();

        $this->assertTrue($this->user->isFollowing($this->other));
    }

    /** フォロー解除ができる */
    public function test_user_can_unfollow(): void
    {
        $this->user->followings()->attach($this->other->id);

        $this->actingAs($this->user)
            ->delete(route('follows.destroy', $this->other))
            ->assertRedirect();

        $this->assertFalse($this->user->fresh()->isFollowing($this->other));
    }

    /** 自分自身をフォローできない */
    public function test_user_cannot_follow_themselves(): void
    {
        $this->actingAs($this->user)
            ->post(route('follows.store', $this->user))
            ->assertRedirect();

        $this->assertFalse($this->user->isFollowing($this->user));
    }

    /** フォロー中フィードにフォローした出品者の商品が表示される */
    public function test_feed_shows_followed_user_items(): void
    {
        $this->user->followings()->attach($this->other->id);

        $this->actingAs($this->user)
            ->get(route('feed'))
            ->assertStatus(200)
            ->assertSee('テスト商品');
    }
}
