<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        if (\Illuminate\Support\Facades\DB::connection() instanceof \Illuminate\Database\SQLiteConnection) {
            try {
                $pdo = \Illuminate\Support\Facades\DB::connection()->getPdo();
                $pdo->sqliteCreateFunction('REMOVE_ACCENTS', function ($str) {
                    return self::removeVietnameseAccents($str);
                }, 1);
            } catch (\Exception $e) {
                // Fail-safe if connection not established yet
            }
        }

        \Illuminate\Database\Eloquent\Builder::macro('whereLikeWithoutAccents', function ($column, $value) {
            $driver = $this->getConnection()->getDriverName();
            if ($driver === 'sqlite') {
                return $this->whereRaw("REMOVE_ACCENTS({$column}) LIKE REMOVE_ACCENTS(?)", [$value]);
            }
            return $this->where($column, 'like', $value);
        });

        \Illuminate\Database\Eloquent\Builder::macro('orWhereLikeWithoutAccents', function ($column, $value) {
            $driver = $this->getConnection()->getDriverName();
            if ($driver === 'sqlite') {
                return $this->orWhereRaw("REMOVE_ACCENTS({$column}) LIKE REMOVE_ACCENTS(?)", [$value]);
            }
            return $this->orWhere($column, 'like', $value);
        });

        \Illuminate\Support\Facades\View::composer('layouts.app', function ($view) {
            if (auth()->check()) {
                $userId = auth()->id();
                
                // Đếm số bình luận từ người dùng khác trên các công thức của người dùng hiện tại
                $commentCount = \App\Models\Comment::whereHas('recipe', function ($query) use ($userId) {
                    $query->where('user_id', $userId);
                })->where('user_id', '!=', $userId)->count();

                // Đếm số lượt thích từ người dùng khác trên các công thức của người dùng hiện tại
                $likeCount = \Illuminate\Support\Facades\DB::table('recipe_user_likes')
                    ->join('recipes', 'recipe_user_likes.recipe_id', '=', 'recipes.id')
                    ->where('recipes.user_id', $userId)
                    ->where('recipe_user_likes.user_id', '!=', $userId)
                    ->count();

                // Đếm số lượt lưu từ người dùng khác trên các công thức của người dùng hiện tại
                $saveCount = \Illuminate\Support\Facades\DB::table('recipe_user_saves')
                    ->join('recipes', 'recipe_user_saves.recipe_id', '=', 'recipes.id')
                    ->where('recipes.user_id', $userId)
                    ->where('recipe_user_saves.user_id', '!=', $userId)
                    ->count();

                $unreadInteractionsCount = $commentCount + $likeCount + $saveCount;
            } else {
                $unreadInteractionsCount = 0;
            }

            $view->with('unreadInteractionsCount', $unreadInteractionsCount);
        });
    }

    /**
     * Helper to remove Vietnamese accents.
     */
    public static function removeVietnameseAccents($str): string
    {
        if (!$str) return '';
        $str = preg_replace("/(à|á|ạ|ả|ã|â|ầ|ấ|ậ|ẩ|ẫ|ă|ằ|ắ|ặ|ẳ|ẵ)/u", 'a', $str);
        $str = preg_replace("/(è|é|ẹ|ẻ|ẽ|ê|ề|ế|ệ|ể|ễ)/u", 'e', $str);
        $str = preg_replace("/(ì|í|ị|ỉ|ĩ)/u", 'i', $str);
        $str = preg_replace("/(ò|ó|ọ|ỏ|õ|ô|ồ|ố|ộ|ổ|ỗ|ơ|ờ|ớ|ợ|ở|ỡ)/u", 'o', $str);
        $str = preg_replace("/(ù|ú|ụ|ủ|ũ|ư|ứ|ự|ử|ữ)/u", 'u', $str);
        $str = preg_replace("/(ỳ|ý|ỵ|ỷ|ỹ)/u", 'y', $str);
        $str = preg_replace("/(đ)/u", 'd', $str);
        $str = preg_replace("/(À|Á|Ạ|Ả|Ã|Â|Ầ|Ấ|Ậ|Ẩ|Ẫ|Ă|Ằ|Ắ|Ặ|Ẳ|Ẵ)/u", 'A', $str);
        $str = preg_replace("/(È|É|Ẹ|Ẻ|Ẽ|Ê|Ề|Ế|Ệ|Ể|Ễ)/u", 'E', $str);
        $str = preg_replace("/(Ì|Í|Ị|Ỉ|Ĩ)/u", 'I', $str);
        $str = preg_replace("/(Ò|Ó|Ọ|Ỏ|Õ|Ô|Ồ|Ố|Ộ|Ổ|Ỗ|Ơ|Ờ|Ớ|Ợ|Ở|Ỡ)/u", 'O', $str);
        $str = preg_replace("/(Ù|Ú|Ụ|Ủ|Ũ|Ư|Ứ|Ự|Ử|Ữ)/u", 'U', $str);
        $str = preg_replace("/(Ỳ|Ý|Ỵ|Ỷ|Ỹ)/u", 'Y', $str);
        $str = preg_replace("/(Đ)/u", 'D', $str);
        return strtolower($str);
    }
}
