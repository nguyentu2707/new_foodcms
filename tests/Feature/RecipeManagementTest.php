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

class RecipeManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_can_access_edit_page(): void
    {
        $user = User::factory()->create();
        $category = Category::factory()->create();
        $recipe = Recipe::factory()->create([
            'user_id' => $user->id,
            'category_id' => $category->id,
        ]);

        $response = $this->actingAs($user)->get(route('recipe.edit', $recipe));

        $response->assertStatus(200);
        $response->assertSee($recipe->title);
    }

    public function test_non_owner_cannot_access_edit_page(): void
    {
        $owner = User::factory()->create();
        $otherUser = User::factory()->create();
        $category = Category::factory()->create();
        $recipe = Recipe::factory()->create([
            'user_id' => $owner->id,
            'category_id' => $category->id,
        ]);

        $response = $this->actingAs($otherUser)->get(route('recipe.edit', $recipe));

        $response->assertRedirect(route('home'));
        $response->assertSessionHas('error');
    }

    public function test_owner_can_update_recipe_successfully(): void
    {
        Storage::fake('public');

        $user = User::factory()->create();
        $category = Category::factory()->create();
        $recipe = Recipe::factory()->create([
            'user_id' => $user->id,
            'category_id' => $category->id,
            'title' => 'Món Cũ',
        ]);

        $mainImage = UploadedFile::fake()->image('updated_main.jpg');
        $stepImage = UploadedFile::fake()->image('updated_step_1.jpg');

        $updateData = [
            'title' => 'Món Mới Cực Ngon',
            'description' => 'Mô tả đã được cập nhật.',
            'time_to_cook' => 60,
            'difficulty' => 'khó',
            'category_id' => $category->id,
            'image' => $mainImage,
            'tips' => 'Mẹo mới.',
            'ingredients' => [
                [
                    'name' => 'Nguyên liệu mới',
                    'quantity' => '100',
                    'unit' => 'g',
                ]
            ],
            'steps' => [
                [
                    'content' => 'Bước cập nhật 1.',
                    'image' => $stepImage,
                ]
            ]
        ];

        $response = $this->actingAs($user)->put(route('recipe.update', $recipe), $updateData);

        $recipe->refresh();
        $response->assertRedirect(route('recipe.detail', $recipe->slug));

        $this->assertEquals('Món Mới Cực Ngon', $recipe->title);
        $this->assertEquals(60, $recipe->time_to_cook);
        $this->assertEquals('khó', $recipe->difficulty);

        // Check file storage
        $this->assertNotNull($recipe->image);
        Storage::disk('public')->assertExists(str_replace('/storage/', '', $recipe->image));

        // Check ingredients
        $this->assertCount(1, $recipe->ingredients);
        $this->assertEquals('Nguyên liệu mới', $recipe->ingredients->first()->name);

        // Check steps
        $this->assertCount(1, $recipe->steps);
        $this->assertEquals('Bước cập nhật 1.', $recipe->steps->first()->content);
        Storage::disk('public')->assertExists(str_replace('/storage/', '', $recipe->steps->first()->image));
    }

    public function test_non_owner_cannot_update_recipe(): void
    {
        $owner = User::factory()->create();
        $otherUser = User::factory()->create();
        $category = Category::factory()->create();
        $recipe = Recipe::factory()->create([
            'user_id' => $owner->id,
            'category_id' => $category->id,
            'title' => 'Món Cũ',
        ]);

        $updateData = [
            'title' => 'Món Hack',
            'time_to_cook' => 10,
            'difficulty' => 'dễ',
            'category_id' => $category->id,
            'ingredients' => [
                [
                    'name' => 'Hack',
                ]
            ],
            'steps' => [
                [
                    'content' => 'Hack step',
                ]
            ]
        ];

        $response = $this->actingAs($otherUser)->put(route('recipe.update', $recipe), $updateData);

        $response->assertRedirect(route('home'));
        $this->assertEquals('Món Cũ', $recipe->refresh()->title);
    }

    public function test_owner_can_delete_recipe_successfully(): void
    {
        Storage::fake('public');

        $user = User::factory()->create();
        $category = Category::factory()->create();

        $mainImage = UploadedFile::fake()->image('to_delete_main.jpg');
        $stepImage = UploadedFile::fake()->image('to_delete_step.jpg');

        // Store file manually to mimic real storage paths
        $mainPath = Storage::disk('public')->putFile('recipes', $mainImage);
        $stepPath = Storage::disk('public')->putFile('steps', $stepImage);

        $recipe = Recipe::factory()->create([
            'user_id' => $user->id,
            'category_id' => $category->id,
            'image' => Storage::url($mainPath),
        ]);

        Step::create([
            'recipe_id' => $recipe->id,
            'order' => 1,
            'content' => 'Test step content',
            'image' => Storage::url($stepPath),
        ]);

        // Assert files exist before delete
        Storage::disk('public')->assertExists($mainPath);
        Storage::disk('public')->assertExists($stepPath);

        $response = $this->actingAs($user)->delete(route('recipe.destroy', $recipe));

        $response->assertRedirect(route('kitchen.index'));
        $this->assertDatabaseMissing('recipes', ['id' => $recipe->id]);
        $this->assertDatabaseMissing('steps', ['recipe_id' => $recipe->id]);

        // Assert files are deleted
        Storage::disk('public')->assertMissing($mainPath);
        Storage::disk('public')->assertMissing($stepPath);
    }

    public function test_non_owner_cannot_delete_recipe(): void
    {
        $owner = User::factory()->create();
        $otherUser = User::factory()->create();
        $category = Category::factory()->create();
        $recipe = Recipe::factory()->create([
            'user_id' => $owner->id,
            'category_id' => $category->id,
        ]);

        $response = $this->actingAs($otherUser)->delete(route('recipe.destroy', $recipe));

        $response->assertRedirect(route('kitchen.index'));
        $this->assertDatabaseHas('recipes', ['id' => $recipe->id]);
    }

    public function test_accentless_search_finds_accented_recipes(): void
    {
        $user = User::factory()->create();
        $category = Category::factory()->create();
        
        Recipe::factory()->create([
            'user_id' => $user->id,
            'category_id' => $category->id,
            'title' => 'Món ngon mỗi ngày',
        ]);
        
        Recipe::factory()->create([
            'user_id' => $user->id,
            'category_id' => $category->id,
            'title' => 'Bún chả Hà Nội',
        ]);

        // Search for 'mon' should match 'Món ngon mỗi ngày'
        $response = $this->get('/search?query=mon');
        $response->assertSee('Món ngon mỗi ngày');
        $response->assertDontSee('Bún chả Hà Nội');

        // Search for 'ha noi' should match 'Bún chả Hà Nội'
        $response2 = $this->get('/search?query=ha%20noi');
        $response2->assertSee('Bún chả Hà Nội');
        $response2->assertDontSee('Món ngon mỗi ngày');
    }
}
