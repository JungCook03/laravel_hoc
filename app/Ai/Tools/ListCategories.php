<?php

namespace App\Ai\Tools;

use App\Models\Category;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Ai\Contracts\Tool;
use Laravel\Ai\Tools\Request;
use Stringable;

class ListCategories implements Tool
{
    /**
     * Get the description of the tool's purpose.
     */
    public function description(): Stringable|string
    {
        return 'Liệt kê toàn bộ danh mục sản phẩm của cửa hàng kèm số lượng sản phẩm trong mỗi danh mục.';
    }

    /**
     * Execute the tool.
     */
    public function handle(Request $request): Stringable|string
    {
        $categories = Category::withCount('products')->orderBy('name')->get();

        if ($categories->isEmpty()) {
            return 'Cửa hàng chưa có danh mục nào.';
        }

        return $categories
            ->map(fn (Category $category): string => "- {$category->name} ({$category->products_count} sản phẩm)")
            ->implode("\n");
    }

    /**
     * Get the tool's schema definition.
     */
    public function schema(JsonSchema $schema): array
    {
        return [];
    }
}
