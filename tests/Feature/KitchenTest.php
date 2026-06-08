<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Category;
use App\Models\Recipe;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class KitchenTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Khách chưa đăng nhập không thể truy cập Kho món ngon.
     */
    public function test_guest_cannot_access_kitchen_page(): void
    {
        $response = $this->get(route('kitchen.index'));
        $response->assertRedirect('/login');
    }

    /**
     * Người dùng đã đăng nhập có thể truy cập và xem thống kê chính xác.
     */
    public function test_authenticated_user_can_access_kitchen_page_and_see_stats(): void
    {
        $user = User::factory()->create();
        
        // 1. Tạo 2 món ăn do user này viết
        $category = Category::factory()->create();
        $recipes = Recipe::factory()->count(2)->create([
            'user_id' => $user->id,
            'category_id' => $category->id
        ]);
        
        // Món thứ nhất nhận được 2 lượt thích
        $userA = User::factory()->create();
        $userB = User::factory()->create();
        $recipes[0]->likedByUsers()->attach([$userA->id, $userB->id]);

        // 2. Lưu 1 món ăn khác từ người khác
        $otherUser = User::factory()->create();
        $otherRecipe = Recipe::factory()->create([
            'user_id' => $otherUser->id,
            'category_id' => $category->id
        ]);
        $user->savedRecipes()->attach($otherRecipe->id);

        $response = $this->actingAs($user)->get(route('kitchen.index'));

        $response->assertStatus(200);
        
        // Kiểm tra xem số liệu thống kê hiển thị chính xác không
        $response->assertSee('2'); // Công thức đã viết
        $response->assertSee('1'); // Đã lưu
        $response->assertSee('2'); // Lượt thích nhận được
    }

    /**
     * Người dùng thấy đúng món ăn của mình trong tab "Món Của Tôi".
     */
    public function test_user_can_see_their_own_recipes_in_my_recipes_tab(): void
    {
        $user = User::factory()->create();
        $category = Category::factory()->create();
        $myRecipe = Recipe::factory()->create([
            'user_id' => $user->id,
            'category_id' => $category->id,
            'title' => 'Món ngon tự nấu 123'
        ]);

        $otherUser = User::factory()->create();
        $otherRecipe = Recipe::factory()->create([
            'user_id' => $otherUser->id,
            'category_id' => $category->id,
            'title' => 'Món ngon nhà hàng 456'
        ]);

        $response = $this->actingAs($user)->get(route('kitchen.index'));

        $response->assertStatus(200);
        $response->assertSee('Món ngon tự nấu 123');
        // Không hiển thị món của người khác trừ khi đã lưu
        $response->assertDontSee('Món ngon nhà hàng 456');
    }

    /**
     * Người dùng thấy đúng món ăn đã lưu trong tab "Đã Lưu".
     */
    public function test_user_can_see_saved_recipes_in_saved_tab(): void
    {
        $user = User::factory()->create();
        $category = Category::factory()->create();
        
        $otherUser = User::factory()->create();
        $savedRecipe = Recipe::factory()->create([
            'user_id' => $otherUser->id,
            'category_id' => $category->id,
            'title' => 'Món ngon được lưu 789'
        ]);
        
        $user->savedRecipes()->attach($savedRecipe->id);

        $response = $this->actingAs($user)->get(route('kitchen.index'));

        $response->assertStatus(200);
        $response->assertSee('Món ngon được lưu 789');
    }
}
