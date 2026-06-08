<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Recipe;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CulinaryRoleUpgradeTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Test default role is beginner.
     */
    public function test_default_role_is_beginner()
    {
        $user = User::factory()->create();

        $this->assertEquals('beginner', $user->role);
        $this->assertEquals('Người mới (Beginner)', $user->role_label);
    }

    /**
     * Test user auto-upgrades to homecook.
     */
    public function test_user_auto_upgrades_to_homecook()
    {
        $user = User::factory()->create(['role' => 'beginner']);
        
        // Create 3 recipes for the user
        $recipes = Recipe::factory()->count(3)->create(['user_id' => $user->id]);

        // At 0 likes, role should still be beginner
        $user->updateCulinaryRole();
        $this->assertEquals('beginner', $user->role);

        // Give them 5 likes (by 5 different users)
        $likers = User::factory()->count(5)->create();
        foreach ($likers as $liker) {
            $liker->likedRecipes()->attach($recipes[0]->id);
        }

        // Trigger rank update
        $user->updateCulinaryRole();

        $this->assertEquals('homecook', $user->role);
        $this->assertEquals('Đầu bếp tại gia (Home Cook)', $user->role_label);
    }

    /**
     * Test user auto-upgrades to prochef.
     */
    public function test_user_auto_upgrades_to_prochef()
    {
        $user = User::factory()->create(['role' => 'beginner']);
        
        // Create 10 recipes for the user
        $recipes = Recipe::factory()->count(10)->create(['user_id' => $user->id]);

        // Give them 20 likes
        $likers = User::factory()->count(20)->create();
        foreach ($likers as $index => $liker) {
            // Distribute likes across their recipes
            $recipeIndex = $index % 10;
            $liker->likedRecipes()->attach($recipes[$recipeIndex]->id);
        }

        // Trigger rank update
        $user->updateCulinaryRole();

        $this->assertEquals('prochef', $user->role);
        $this->assertEquals('Đầu bếp chuyên nghiệp (Pro Chef)', $user->role_label);
    }

    /**
     * Test user cannot auto-upgrade to masterchef.
     */
    public function test_user_cannot_auto_upgrade_to_masterchef()
    {
        $user = User::factory()->create(['role' => 'prochef']);
        
        // Give them extreme stats (e.g. 50 recipes, 100 likes)
        $recipes = Recipe::factory()->count(50)->create(['user_id' => $user->id]);
        $likers = User::factory()->count(100)->create();
        foreach ($likers as $index => $liker) {
            $recipeIndex = $index % 50;
            $liker->likedRecipes()->attach($recipes[$recipeIndex]->id);
        }

        // Trigger rank update
        $user->updateCulinaryRole();

        // Should still be prochef (cannot auto-upgrade to masterchef)
        $this->assertEquals('prochef', $user->role);
    }

    /**
     * Test masterchef role is preserved and not demoted.
     */
    public function test_masterchef_role_is_preserved_and_not_demoted()
    {
        $user = User::factory()->create(['role' => 'masterchef']);
        
        // Even with 0 recipes and 0 likes, masterchef should not be demoted
        $user->updateCulinaryRole();

        $this->assertEquals('masterchef', $user->role);
    }
}
