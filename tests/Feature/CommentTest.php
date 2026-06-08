<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Category;
use App\Models\Recipe;
use App\Models\Comment;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CommentTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Khách chưa đăng nhập không thể đăng bình luận.
     */
    public function test_guest_cannot_post_comment(): void
    {
        $recipe = Recipe::factory()->create();

        $response = $this->post(route('comment.store', $recipe->id), [
            'content' => 'Món ăn trông ngon quá!'
        ]);

        $response->assertRedirect('/login');
        $this->assertEquals(0, Comment::count());
    }

    /**
     * Người dùng đã đăng nhập có thể đăng bình luận thành công.
     */
    public function test_authenticated_user_can_post_comment(): void
    {
        $user = User::factory()->create();
        $recipe = Recipe::factory()->create();

        $response = $this->actingAs($user)->post(route('comment.store', $recipe->id), [
            'content' => 'Món ăn trông rất tuyệt vời!'
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success', 'Bình luận của bạn đã được đăng thành công!');
        
        $this->assertEquals(1, Comment::count());
        $comment = Comment::first();
        $this->assertEquals($user->id, $comment->user_id);
        $this->assertEquals($recipe->id, $comment->recipe_id);
        $this->assertEquals('Món ăn trông rất tuyệt vời!', $comment->content);
    }

    /**
     * Kiểm tra xác thực khi gửi bình luận trống.
     */
    public function test_post_comment_validation_fails_for_empty_content(): void
    {
        $user = User::factory()->create();
        $recipe = Recipe::factory()->create();

        $response = $this->actingAs($user)->post(route('comment.store', $recipe->id), [
            'content' => ''
        ]);

        $response->assertSessionHasErrors(['content']);
        $this->assertEquals(0, Comment::count());
    }

    /**
     * Kiểm tra xác thực khi gửi bình luận quá dài.
     */
    public function test_post_comment_validation_fails_for_long_content(): void
    {
        $user = User::factory()->create();
        $recipe = Recipe::factory()->create();

        $response = $this->actingAs($user)->post(route('comment.store', $recipe->id), [
            'content' => str_repeat('A', 1001)
        ]);

        $response->assertSessionHasErrors(['content']);
        $this->assertEquals(0, Comment::count());
    }

    /**
     * Bình luận hiển thị trên trang chi tiết món ăn.
     */
    public function test_comments_are_visible_on_recipe_detail_page(): void
    {
        $recipe = Recipe::factory()->create();
        $user = User::factory()->create();
        $comment = Comment::factory()->create([
            'recipe_id' => $recipe->id,
            'user_id' => $user->id,
            'content' => 'Bình luận đặc sắc nhất năm'
        ]);

        $response = $this->get(route('recipe.detail', $recipe->slug));

        $response->assertStatus(200);
        $response->assertSee('Bình luận đặc sắc nhất năm');
        $response->assertSee($user->name);
    }

    /**
     * Người dùng có thể thích và bỏ thích món ăn.
     */
    public function test_user_can_like_recipe(): void
    {
        $user = User::factory()->create();
        $recipe = Recipe::factory()->create();

        // 1. Thích món ăn
        $response = $this->actingAs($user)->post(route('recipe.like', $recipe->id));
        $response->assertRedirect();
        $response->assertSessionHas('success', 'Đã thích món ăn!');
        $this->assertTrue($user->likedRecipes()->where('recipe_id', $recipe->id)->exists());

        // 2. Bỏ thích món ăn
        $response = $this->actingAs($user)->post(route('recipe.like', $recipe->id));
        $response->assertRedirect();
        $response->assertSessionHas('success', 'Đã bỏ thích món ăn!');
        $this->assertFalse($user->likedRecipes()->where('recipe_id', $recipe->id)->exists());
    }

    /**
     * Người dùng có thể lưu và bỏ lưu món ăn vào thư viện.
     */
    public function test_user_can_save_recipe(): void
    {
        $user = User::factory()->create();
        $recipe = Recipe::factory()->create();

        // 1. Lưu món ăn
        $response = $this->actingAs($user)->post(route('recipe.save', $recipe->id));
        $response->assertRedirect();
        $response->assertSessionHas('success', 'Đã lưu món ăn vào thư viện!');
        $this->assertTrue($user->savedRecipes()->where('recipe_id', $recipe->id)->exists());

        // 2. Bỏ lưu món ăn
        $response = $this->actingAs($user)->post(route('recipe.save', $recipe->id));
        $response->assertRedirect();
        $response->assertSessionHas('success', 'Đã hủy lưu món ăn khỏi thư viện!');
        $this->assertFalse($user->savedRecipes()->where('recipe_id', $recipe->id)->exists());
    }

    /**
     * Người dùng có thể thích, đổi thành không thích, và bỏ thích bình luận.
     */
    public function test_user_can_react_to_comment(): void
    {
        $user = User::factory()->create();
        $recipe = Recipe::factory()->create();
        $comment = Comment::factory()->create([
            'recipe_id' => $recipe->id,
            'user_id' => $user->id,
        ]);

        // 1. Thích bình luận
        $response = $this->actingAs($user)->post(route('comment.react', $comment->id), [
            'type' => 'like'
        ]);
        $response->assertRedirect();
        $response->assertSessionHas('success', 'Đã thích bình luận!');
        $this->assertEquals(1, $comment->reactions()->where('user_id', $user->id)->where('type', 'like')->count());

        // 2. Đổi sang không thích bình luận
        $response = $this->actingAs($user)->post(route('comment.react', $comment->id), [
            'type' => 'dislike'
        ]);
        $response->assertRedirect();
        $response->assertSessionHas('success', 'Đã không thích bình luận!');
        $this->assertEquals(1, $comment->reactions()->where('user_id', $user->id)->where('type', 'dislike')->count());
        $this->assertEquals(0, $comment->reactions()->where('user_id', $user->id)->where('type', 'like')->count());

        // 3. Nhấp lại không thích để hủy tương tác
        $response = $this->actingAs($user)->post(route('comment.react', $comment->id), [
            'type' => 'dislike'
        ]);
        $response->assertRedirect();
        $response->assertSessionHas('success', 'Đã bỏ không thích bình luận!');
        $this->assertEquals(0, $comment->reactions()->where('user_id', $user->id)->count());
    }

    /**
     * Người dùng có thể báo cáo/tố cáo bình luận xấu.
     */
    public function test_user_can_report_comment(): void
    {
        $user = User::factory()->create();
        $recipe = Recipe::factory()->create();
        $comment = Comment::factory()->create([
            'recipe_id' => $recipe->id,
            'user_id' => $user->id,
        ]);

        // 1. Gửi tố cáo với lý do có sẵn
        $response = $this->actingAs($user)->post(route('comment.report', $comment->id), [
            'reason' => 'Spam hoặc quảng cáo'
        ]);
        $response->assertRedirect();
        $response->assertSessionHas('success', 'Tố cáo bình luận thành công! Ban quản trị sẽ xử lý sớm nhất.');
        $this->assertEquals(1, $comment->reports()->where('user_id', $user->id)->where('reason', 'Spam hoặc quảng cáo')->count());

        // 2. Không được phép tố cáo lại cùng bình luận
        $response = $this->actingAs($user)->post(route('comment.report', $comment->id), [
            'reason' => 'Ngôn từ kích động'
        ]);
        $response->assertRedirect();
        $response->assertSessionHas('error', 'Bạn đã gửi báo cáo tố cáo bình luận này trước đó.');
        $this->assertEquals(1, $comment->reports()->where('user_id', $user->id)->count());
    }

    /**
     * Người dùng có thể báo cáo với lý do tự nhập.
     */
    public function test_user_can_report_comment_with_custom_reason(): void
    {
        $user = User::factory()->create();
        $recipe = Recipe::factory()->create();
        $comment = Comment::factory()->create([
            'recipe_id' => $recipe->id,
            'user_id' => $user->id,
        ]);

        // Tố cáo với lý do tự chọn "Khác" và điền lý do chi tiết
        $response = $this->actingAs($user)->post(route('comment.report', $comment->id), [
            'reason' => 'Khác',
            'custom_reason' => 'Nội dung chứa thông tin sai lệch nghiêm trọng.'
        ]);
        $response->assertRedirect();
        $response->assertSessionHas('success', 'Tố cáo bình luận thành công! Ban quản trị sẽ xử lý sớm nhất.');
        $this->assertEquals(1, $comment->reports()->where('user_id', $user->id)->where('reason', 'Khác: Nội dung chứa thông tin sai lệch nghiêm trọng.')->count());
    }
}
