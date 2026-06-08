<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Category;
use App\Models\Recipe;
use App\Models\Step;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WalletAndRecipePurchaseTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Test nạp tiền vào ví.
     */
    public function test_user_can_deposit_money_into_wallet(): void
    {
        $user = User::factory()->create(['balance' => 100000.00]);

        $response = $this->actingAs($user)->post('/wallet/deposit', [
            'amount' => 200000,
        ]);

        $response->assertRedirect();
        $this->assertEquals(300000.00, $user->fresh()->balance);
    }

    /**
     * Test nạp tiền không hợp lệ.
     */
    public function test_user_cannot_deposit_invalid_amount(): void
    {
        $user = User::factory()->create(['balance' => 0]);

        $response = $this->actingAs($user)->post('/wallet/deposit', [
            'amount' => 5000, // nhỏ hơn mức tối thiểu 10k
        ]);

        $response->assertSessionHasErrors('amount');
        $this->assertEquals(0, $user->fresh()->balance);
    }

    /**
     * Test tạo công thức tính phí.
     */
    public function test_user_can_create_paid_recipe(): void
    {
        $user = User::factory()->create(['is_premium' => false]);
        $category = Category::factory()->create();

        $recipeData = [
            'title' => 'Bún Bò Huế Đặc Biệt',
            'description' => 'Công thức bún bò Huế trứ danh.',
            'time_to_cook' => 60,
            'difficulty' => 'khó',
            'category_id' => $category->id,
            'is_premium' => '1',
            'price' => '50000',
            'ingredients' => [
                ['name' => 'Bún sợi to', 'quantity' => '500', 'unit' => 'g'],
            ],
            'steps' => [
                ['content' => 'Ninh xương bò và giò heo lấy nước dùng.', 'image' => null],
            ]
        ];

        $response = $this->actingAs($user)->post('/recipe/create', $recipeData);

        $recipe = Recipe::first();
        $this->assertNotNull($recipe);
        $response->assertRedirect(route('recipe.detail', $recipe->slug));

        $this->assertTrue((bool)$recipe->is_premium);
        $this->assertEquals(50000.00, $recipe->price);
    }

    /**
     * Test xem công thức trả phí (các trạng thái khóa/mở khóa).
     */
    public function test_view_paid_recipe_lock_states(): void
    {
        $author = User::factory()->create(['is_premium' => false]);
        $category = Category::factory()->create();
        $recipe = Recipe::factory()->create([
            'user_id' => $author->id,
            'category_id' => $category->id,
            'is_premium' => true,
            'price' => 50000.00,
        ]);

        // Tạo 5 bước
        for ($i = 1; $i <= 5; $i++) {
            Step::create([
                'recipe_id' => $recipe->id,
                'order' => $i,
                'content' => "Bước $i",
            ]);
        }

        // 1. Khách vãng lai (guest) hoặc người dùng thường chưa mua -> Bị khóa (isAuthorized = false)
        // Nhìn thấy các bước cơ bản, nhưng bí quyết bị khóa
        $guestView = $this->get(route('recipe.detail', $recipe->slug));
        $guestView->assertStatus(200);
        $guestView->assertSee('Bí quyết Master Chef');
        $guestView->assertSee('blur-md'); // Lớp blur trên các bước sau bước 3

        // 2. Tác giả công thức -> Không bị khóa
        $authorView = $this->actingAs($author)->get(route('recipe.detail', $recipe->slug));
        $authorView->assertStatus(200);
        $authorView->assertDontSee('Bí quyết Master Chef');

        // 3. Admin -> Không bị khóa
        $admin = User::factory()->create(['is_admin' => true]);
        $adminView = $this->actingAs($admin)->get(route('recipe.detail', $recipe->slug));
        $adminView->assertStatus(200);
        $adminView->assertDontSee('Bí quyết Master Chef');

        // 4. Người dùng Premium -> Không bị khóa
        $premiumUser = User::factory()->create(['is_premium' => true]);
        $premiumView = $this->actingAs($premiumUser)->get(route('recipe.detail', $recipe->slug));
        $premiumView->assertStatus(200);
        $premiumView->assertDontSee('Bí quyết Master Chef');
    }

    /**
     * Test mua công thức trả phí thành công.
     */
    public function test_purchase_paid_recipe_successfully(): void
    {
        $adminKiet = User::factory()->create([
            'username' => 'kiet',
            'balance' => 0.00,
            'is_admin' => true,
        ]);
        $author = User::factory()->create(['balance' => 0, 'is_premium' => false]);
        $buyer = User::factory()->create(['balance' => 100000.00, 'is_premium' => false]);
        $category = Category::factory()->create();

        $recipe = Recipe::factory()->create([
            'user_id' => $author->id,
            'category_id' => $category->id,
            'is_premium' => true,
            'price' => 40000.00,
        ]);

        $response = $this->actingAs($buyer)->post(route('recipe.purchase', $recipe->id));

        $response->assertRedirect(route('recipe.detail', $recipe->slug));
        $response->assertSessionHas('success');

        // Số dư thay đổi
        $this->assertEquals(60000.00, $buyer->fresh()->balance);
        $this->assertEquals(38000.00, $author->fresh()->balance); // 40k - 5% tax (2k)
        $this->assertEquals(2000.00, $adminKiet->fresh()->balance); // Tax goes to admin kiet

        // Ghi nhận lịch sử mua
        $this->assertTrue($buyer->purchasedRecipes()->where('recipe_id', $recipe->id)->exists());

        // Sau khi mua, xem không còn bị khóa
        $viewAfterPurchase = $this->actingAs($buyer)->get(route('recipe.detail', $recipe->slug));
        $viewAfterPurchase->assertDontSee('Bí quyết Master Chef');
    }

    /**
     * Test mua công thức từ tác giả Premium thì chỉ chịu 1% thuế.
     */
    public function test_purchase_paid_recipe_with_premium_author_applies_one_percent_tax(): void
    {
        $adminKiet = User::factory()->create([
            'username' => 'kiet',
            'balance' => 0.00,
            'is_admin' => true,
        ]);
        $author = User::factory()->create(['balance' => 0, 'is_premium' => true]); // Tác giả Premium
        $buyer = User::factory()->create(['balance' => 100000.00, 'is_premium' => false]);
        $category = Category::factory()->create();

        $recipe = Recipe::factory()->create([
            'user_id' => $author->id,
            'category_id' => $category->id,
            'is_premium' => true,
            'price' => 40000.00,
        ]);

        $response = $this->actingAs($buyer)->post(route('recipe.purchase', $recipe->id));

        $response->assertRedirect(route('recipe.detail', $recipe->slug));

        // Số dư thay đổi (1% thuế của 40k = 400đ)
        $this->assertEquals(60000.00, $buyer->fresh()->balance);
        $this->assertEquals(39600.00, $author->fresh()->balance); // 40k - 1% tax (400đ)
        $this->assertEquals(400.00, $adminKiet->fresh()->balance); // Thuế chuyển cho admin kiet
    }

    /**
     * Test mua công thức thất bại do không đủ tiền.
     */
    public function test_purchase_paid_recipe_fails_due_to_insufficient_balance(): void
    {
        $author = User::factory()->create(['balance' => 0, 'is_premium' => false]);
        $buyer = User::factory()->create(['balance' => 10000.00, 'is_premium' => false]); // chỉ có 10k
        $category = Category::factory()->create();

        $recipe = Recipe::factory()->create([
            'user_id' => $author->id,
            'category_id' => $category->id,
            'is_premium' => true,
            'price' => 50000.00, // giá 50k
        ]);

        $response = $this->actingAs($buyer)->post(route('recipe.purchase', $recipe->id));

        $response->assertSessionHas('error');
        $this->assertEquals(10000.00, $buyer->fresh()->balance);
        $this->assertEquals(0, $author->fresh()->balance);
        $this->assertFalse($buyer->purchasedRecipes()->where('recipe_id', $recipe->id)->exists());
    }

    /**
     * Test mở khóa công thức bằng quảng cáo thành công.
     */
    public function test_unlock_recipe_via_ad_successfully(): void
    {
        $author = User::factory()->create(['is_premium' => false]);
        $buyer = User::factory()->create(['balance' => 0, 'is_premium' => false]); // 0đ vẫn mở khóa được bằng Ad
        $category = Category::factory()->create();

        $recipe = Recipe::factory()->create([
            'user_id' => $author->id,
            'category_id' => $category->id,
            'is_premium' => true,
            'price' => 50000.00,
        ]);

        $response = $this->actingAs($buyer)->post(route('recipe.unlock-via-ad', $recipe->id));

        $response->assertJson(['success' => true]);

        // Mở khóa với phí = 0
        $this->assertTrue($buyer->purchasedRecipes()->where('recipe_id', $recipe->id)->exists());
        $this->assertEquals(0.00, $buyer->purchasedRecipes()->first()->pivot->price);
        $this->assertEquals(0, $buyer->fresh()->balance); // Số dư nguyên vẹn
    }

    /**
     * Test đăng ký Premium thành công.
     */
    public function test_buy_premium_successfully(): void
    {
        $user = User::factory()->create(['balance' => 120000.00, 'is_premium' => false]);

        $response = $this->actingAs($user)->post(route('premium.buy'));

        $response->assertRedirect(route('home'));
        $response->assertSessionHas('success');

        $user = $user->fresh();
        $this->assertTrue($user->is_premium);
        $this->assertEquals(20000.00, $user->balance); // Trừ 100k
    }

    /**
     * Test đăng ký Premium thất bại do thiếu số dư.
     */
    public function test_buy_premium_fails_due_to_insufficient_balance(): void
    {
        $user = User::factory()->create(['balance' => 50000.00, 'is_premium' => false]); // chỉ có 50k

        $response = $this->actingAs($user)->post(route('premium.buy'));

        $response->assertRedirect(route('wallet.index'));
        $response->assertSessionHas('error');

        $user = $user->fresh();
        $this->assertFalse($user->is_premium);
        $this->assertEquals(50000.00, $user->balance); // Số dư nguyên vẹn
    }

    /**
     * Test không cho phép xem quảng cáo đối với công thức của Master Chef.
     */
    public function test_ad_unlock_fails_for_master_chef(): void
    {
        // Gordon Ramsay có email @chef.com -> là Master Chef
        $masterChef = User::factory()->create([
            'username' => 'gordon',
            'email' => 'gordon@chef.com',
            'is_premium' => false,
        ]);
        $buyer = User::factory()->create(['is_premium' => false]);
        $category = Category::factory()->create();

        $recipe = Recipe::factory()->create([
            'user_id' => $masterChef->id,
            'category_id' => $category->id,
            'is_premium' => true,
            'price' => 50000.00,
        ]);

        $response = $this->actingAs($buyer)->post(route('recipe.unlock-via-ad', $recipe->id));
        $response->assertStatus(400);
        $response->assertJsonFragment([
            'success' => false,
            'message' => 'Công thức của Master Chef chỉ được mua bằng phí, không thể mở khóa bằng quảng cáo!'
        ]);
    }

    /**
     * Test giới hạn mở khóa tối đa 3 công thức qua ad trong 24 giờ.
     */
    public function test_ad_unlock_limit_of_three_per_day(): void
    {
        $author = User::factory()->create(['is_premium' => false]);
        $buyer = User::factory()->create(['is_premium' => false]);
        $category = Category::factory()->create();

        $recipes = [];
        for ($i = 0; $i < 4; $i++) {
            $recipes[] = Recipe::factory()->create([
                'user_id' => $author->id,
                'category_id' => $category->id,
                'is_premium' => true,
                'price' => 20000.00,
            ]);
        }

        // Mở khóa 3 công thức đầu tiên bằng Ad -> OK
        for ($i = 0; $i < 3; $i++) {
            $response = $this->actingAs($buyer)->post(route('recipe.unlock-via-ad', $recipes[$i]->id));
            $response->assertJson(['success' => true]);
        }

        // Mở khóa công thức thứ 4 -> Bị chặn
        $response = $this->actingAs($buyer)->post(route('recipe.unlock-via-ad', $recipes[3]->id));
        $response->assertStatus(400);
        $response->assertJsonFragment(['success' => false]);
        $this->assertStringContainsString('giới hạn', $response->json('message'));
    }

    /**
     * Test mở khóa bằng quảng cáo tự động bị khóa lại sau 24h.
     */
    public function test_ad_unlock_expires_after_24_hours(): void
    {
        $author = User::factory()->create(['is_premium' => false]);
        $buyer = User::factory()->create(['is_premium' => false]);
        $category = Category::factory()->create();

        $recipe = Recipe::factory()->create([
            'user_id' => $author->id,
            'category_id' => $category->id,
            'is_premium' => true,
            'price' => 50000.00,
        ]);

        // Tạo 5 bước để test lock/blur
        for ($i = 1; $i <= 5; $i++) {
            Step::create([
                'recipe_id' => $recipe->id,
                'order' => $i,
                'content' => "Bước $i",
            ]);
        }

        // Mở khóa quảng cáo
        $this->actingAs($buyer)->post(route('recipe.unlock-via-ad', $recipe->id));
        $this->assertTrue($buyer->purchasedRecipes()->where('recipe_id', $recipe->id)->exists());

        // Lùi thời gian về 25 tiếng trước
        $buyer->purchasedRecipes()->updateExistingPivot($recipe->id, [
            'created_at' => now()->subHours(25),
            'updated_at' => now()->subHours(25),
        ]);

        // Truy cập lại trang chi tiết công thức -> Bị khóa lại
        $response = $this->actingAs($buyer)->get(route('recipe.detail', $recipe->slug));
        $response->assertSee('Bí quyết Master Chef');
        $response->assertSee('blur-md');
    }

    /**
     * Test danh sách công thức trả phí ở trang chủ được sắp xếp theo lượng tương tác giảm dần và tối đa 10 cái.
     */
    public function test_homepage_premium_recipes_ordered_by_interactions_descending_and_limited_to_ten(): void
    {
        $author = User::factory()->create(['is_premium' => false]);
        $category = Category::factory()->create();

        // Tạo 12 công thức premium
        $recipes = [];
        for ($i = 1; $i <= 12; $i++) {
            $recipes[$i] = Recipe::factory()->create([
                'user_id' => $author->id,
                'category_id' => $category->id,
                'is_premium' => true,
                'price' => 10000.00,
                'title' => "Premium Recipe $i",
            ]);
        }

        // Thêm tương tác cho Recipe 5 (có nhiều tương tác nhất: 3 likes)
        $users = User::factory(3)->create(['is_premium' => false]);
        $recipes[5]->likedByUsers()->attach($users->pluck('id')->toArray());

        // Thêm tương tác cho Recipe 8 (2 likes)
        $recipes[8]->likedByUsers()->attach($users->take(2)->pluck('id')->toArray());

        // Thêm tương tác cho Recipe 2 (1 like)
        $recipes[2]->likedByUsers()->attach($users->take(1)->pluck('id')->toArray());

        $response = $this->get('/');
        $response->assertStatus(200);

        // Lấy premiumRecipes truyền qua view
        $premiumRecipes = $response->viewData('premiumRecipes');

        // Phải giới hạn tối đa 10
        $this->assertCount(10, $premiumRecipes);

        // Recipe 5 phải đứng đầu
        $this->assertEquals($recipes[5]->id, $premiumRecipes->first()->id);

        // Recipe 8 phải đứng nhì
        $this->assertEquals($recipes[8]->id, $premiumRecipes->get(1)->id);

        // Recipe 2 phải đứng ba
        $this->assertEquals($recipes[2]->id, $premiumRecipes->get(2)->id);
    }
}
