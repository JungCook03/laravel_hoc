<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\Order;
use App\Models\Product;
class OrderProductSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $products = Product::factory(20)->create();

        Order::factory(30)->create()->each(function ($order) use ($products) {
            $randomProducts = $products->random(rand(1, 4));//loại sản phẩm
            $totalPrice = 0;

            foreach ($randomProducts as $product) {
                $quantity = rand(1, 3);//số lượng
                $price = $product->price;//giá sản phẩm
                $totalPrice += $quantity * $price;//tổng tiền

                $order->products()->attach($product->id, [// phương thức chèn dòng mới vào bảng orderproduct
                    'quantity' => $quantity,
                    'price'    => $price,
                ]);
            }

            $order->update(['total_price' => $totalPrice]);
        });

        // 2. Tự động gắn sản phẩm vào tất cả các đơn hàng cũ chưa có sản phẩm (như đơn #1)
        Order::doesntHave('products')->get()->each(function ($order) use ($products) {
            $randomProducts = $products->random(rand(1, 4));
            $totalPrice = 0;

            foreach ($randomProducts as $product) {
                $quantity = rand(1, 3);
                $price = $product->price;
                $totalPrice += $quantity * $price;

                $order->products()->attach($product->id, [
                    'quantity' => $quantity,
                    'price'    => $price,
                ]);
            }

            $order->update(['total_price' => $totalPrice]);
        });

        // 3. Tự động đồng bộ và tính lại total_price cho tất cả các đơn hàng
        Order::with('products')->get()->each(function ($order) {
            $sum = $order->products->sum(function ($product) {
                return $product->pivot->quantity * $product->pivot->price;
            });

            $order->update(['total_price' => $sum]);
        });
    }
}
