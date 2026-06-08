<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Category;
use App\Models\Recipe;
use App\Models\Ingredient;
use App\Models\Step;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class RecipeCreateTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_cannot_access_recipe_creation_page(): void
    {
        $response = $this->get('/recipe/create');
        $response->assertRedirect('/login');
    }

    public function test_authenticated_user_can_access_recipe_creation_page(): void
    {
        $user = User::factory()->create();
        $category = Category::factory()->create(['name' => 'Món Việt']);

        $response = $this->actingAs($user)->get('/recipe/create');

        $response->assertStatus(200);
        $response->assertSee('Món Việt');
    }

    public function test_user_can_create_recipe_successfully(): void
    {
        Storage::fake('public');

        $user = User::factory()->create();
        $category = Category::factory()->create();

        $mainImage = UploadedFile::fake()->image('recipe_main.jpg');
        $stepImage = UploadedFile::fake()->image('step_1.jpg');

        $recipeData = [
            'title' => 'Bún chả Hà Nội ngon tuyệt',
            'description' => 'Món bún chả đặc sản Hà Nội ngon và chuẩn vị.',
            'time_to_cook' => 45,
            'difficulty' => 'trung bình',
            'category_id' => $category->id,
            'image' => $mainImage,
            'tips' => 'Nên nướng thịt bằng than củi để giữ vị ngon đặc trưng.',
            'ingredients' => [
                [
                    'name' => 'Thịt ba chỉ',
                    'quantity' => '500',
                    'unit' => 'g',
                ],
                [
                    'name' => 'Bún tươi',
                    'quantity' => '1',
                    'unit' => 'kg',
                ]
            ],
            'steps' => [
                [
                    'content' => 'Thái thịt mỏng vừa ăn và ướp gia vị.',
                    'image' => $stepImage,
                ],
                [
                    'content' => 'Nướng thịt trên bếp than hoa.',
                    'image' => null,
                ]
            ]
        ];

        $response = $this->actingAs($user)->post('/recipe/create', $recipeData);

        // 1. Kiểm tra chuyển hướng về trang chi tiết công thức
        $recipe = Recipe::first();
        $this->assertNotNull($recipe);
        $response->assertRedirect(route('recipe.detail', $recipe->slug));

        // 2. Kiểm tra thông tin Recipe
        $this->assertEquals('Bún chả Hà Nội ngon tuyệt', $recipe->title);
        $this->assertEquals($category->id, $recipe->category_id);
        $this->assertEquals($user->id, $recipe->user_id);
        $this->assertEquals(45, $recipe->time_to_cook);
        $this->assertEquals('trung bình', $recipe->difficulty);
        $this->assertEquals('Nên nướng thịt bằng than củi để giữ vị ngon đặc trưng.', $recipe->tips);
        
        // Kiểm tra ảnh chính đã được lưu và tạo đường dẫn public
        $this->assertNotNull($recipe->image);
        $this->assertStringContainsString('/storage/recipes/', $recipe->image);
        Storage::disk('public')->assertExists(str_replace('/storage/', '', $recipe->image));

        // 3. Kiểm tra Nguyên liệu (Ingredients)
        $this->assertCount(2, $recipe->ingredients);
        
        $ingredient1 = Ingredient::where('name', 'Thịt ba chỉ')->first();
        $this->assertNotNull($ingredient1);
        $this->assertTrue($recipe->ingredients->contains($ingredient1));
        $this->assertEquals('500', $recipe->ingredients->find($ingredient1->id)->pivot->quantity);
        $this->assertEquals('g', $recipe->ingredients->find($ingredient1->id)->pivot->unit);

        // 4. Kiểm tra các bước thực hiện (Steps)
        $this->assertCount(2, $recipe->steps);
        
        $step1 = $recipe->steps()->where('order', 1)->first();
        $this->assertEquals('Thái thịt mỏng vừa ăn và ướp gia vị.', $step1->content);
        $this->assertNotNull($step1->image);
        $this->assertStringContainsString('/storage/steps/', $step1->image);
        Storage::disk('public')->assertExists(str_replace('/storage/', '', $step1->image));

        $step2 = $recipe->steps()->where('order', 2)->first();
        $this->assertEquals('Nướng thịt trên bếp than hoa.', $step2->content);
        $this->assertNull($step2->image);
    }

    public function test_recipe_validation_fails_with_invalid_data(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post('/recipe/create', [
            'title' => '',
            'category_id' => 9999, // Không tồn tại
            'time_to_cook' => 'not-an-integer',
            'difficulty' => 'không xác định',
            'ingredients' => [],
            'steps' => [],
        ]);

        $response->assertSessionHasErrors([
            'title',
            'category_id',
            'time_to_cook',
            'difficulty',
            'ingredients',
            'steps',
        ]);
    }
}
