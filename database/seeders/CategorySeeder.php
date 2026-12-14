<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Database\Seeder;

class CategorySeeder extends Seeder
{
    /**
     * Danh mục và sản phẩm mẫu (tên => giá VNĐ).
     *
     * @var array<string, array<string, int>>
     */
    public const CATALOG = [
        'Điện thoại' => [
            'iPhone 15 128GB' => 19990000,
            'Samsung Galaxy S24 Ultra 256GB' => 29990000,
            'Xiaomi Redmi Note 13 8GB/128GB' => 4590000,
            'OPPO Reno11 F 5G' => 8490000,
        ],
        'Laptop' => [
            'MacBook Air M2 13 inch 8GB/256GB' => 22990000,
            'Dell Inspiron 15 3520 i5' => 15490000,
            'ASUS Vivobook 15 OLED' => 14990000,
            'Lenovo IdeaPad Slim 3' => 12990000,
        ],
        'Phụ kiện' => [
            'Tai nghe AirPods Pro 2' => 5990000,
            'Sạc dự phòng Anker 10000mAh' => 590000,
            'Chuột không dây Logitech M331' => 349000,
            'Cáp sạc USB-C to Lightning 1m' => 190000,
        ],
        'Đồ gia dụng' => [
            'Nồi cơm điện Sharp 1.8L' => 1290000,
            'Quạt đứng Senko' => 490000,
            'Ấm siêu tốc Sunhouse 1.8L' => 259000,
            'Nồi chiên không dầu Philips 4.1L' => 2490000,
        ],
        'Thời trang' => [
            'Áo thun nam cotton cổ tròn' => 159000,
            'Quần jean nữ ống suông' => 349000,
            'Giày thể thao Biti\'s Hunter' => 899000,
            'Balo laptop chống nước' => 399000,
        ],
    ];

    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        foreach (self::CATALOG as $categoryName => $products) {
            $category = Category::firstOrCreate(['name' => $categoryName]);

            foreach ($products as $productName => $price) {
                Product::updateOrCreate(
                    ['name' => $productName],
                    ['price' => $price, 'quantity' => fake()->numberBetween(0, 50), 'category_id' => $category->id],
                );
            }
        }
    }
}
