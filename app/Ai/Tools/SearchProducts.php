<?php

namespace App\Ai\Tools;

use App\Models\Product;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Database\Eloquent\Builder;
use Laravel\Ai\Contracts\Tool;
use Laravel\Ai\Tools\Request;
use Stringable;

class SearchProducts implements Tool
{
    /**
     * Get the description of the tool's purpose.
     */
    public function description(): Stringable|string
    {
        return 'Tìm sản phẩm đang bán trong cửa hàng theo từ khóa trong tên và/hoặc theo tên danh mục. '
            .'Trả về tên, danh mục, giá bán và số lượng tồn kho. Để trống cả hai để xem các sản phẩm mới nhất.';
    }

    /**
     * Execute the tool.
     */
    public function handle(Request $request): Stringable|string
    {
        $keyword = trim($request->string('keyword')->toString());
        $categoryName = trim($request->string('category')->toString());

        $products = Product::query()
            ->with('category')
            ->when($keyword !== '', fn (Builder $query) => $query->where('name', 'like', "%{$keyword}%"))
            ->when($categoryName !== '', fn (Builder $query) => $query->whereHas(
                'category',
                fn (Builder $categoryQuery) => $categoryQuery->where('name', 'like', "%{$categoryName}%"),
            ))
            ->latest('id')
            ->limit(10)
            ->get();

        if ($products->isEmpty()) {
            return 'Không tìm thấy sản phẩm nào phù hợp.';
        }

        return $products->map(fn (Product $product): string => sprintf(
            '- %s | Danh mục: %s | Giá: %s đ | Tồn kho: %s',
            $product->name,
            $product->category?->name ?? 'Chưa phân loại',
            number_format($product->price),
            $product->quantity > 0 ? $product->quantity : 'Hết hàng',
        ))->implode("\n");
    }

    /**
     * Get the tool's schema definition.
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'keyword' => $schema->string()->description('Từ khóa trong tên sản phẩm, ví dụ "iphone".'),
            'category' => $schema->string()->description('Tên danh mục, ví dụ "Điện thoại".'),
        ];
    }
}
