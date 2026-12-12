<?php

namespace Database\Seeders;
use App\Models\Order;
use App\Models\User;
use App\Models\Tag;
use App\Models\Article;
use App\Models\Product;
// use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
// tạo bao nhiêu cái giả lập
class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        User::factory(10)->create();

        // User::factory()->create([
        //     'name' => 'Test User',
        //     'email' => 'php artisan db:seed',
        //     'role' => 'admin',
        // ]);

        Tag::factory(20)->create();
        Article::factory(50)->create()->each(function($article){
            $ids = range(1, 20);
            shuffle($ids);//trộn
            $sliced = array_slice($ids, 1, 10);
            $article->tags()->attach($sliced);
        });


        // Gọi Seeder tạo Sản phẩm và Đơn hàng
        $this->call([
            OrderProductSeeder::class,
        ]);
    }
}
