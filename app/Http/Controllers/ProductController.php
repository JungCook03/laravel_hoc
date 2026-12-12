<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class ProductController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->input('search', '')); // lấy dữ liệu người dùng gửi lên qua tham số search
        $categoryId = (string) $request->input('category_id', ''); // lấy dữ liệu người dùng gửi lên qua tham số category_id

        $categories = Category::orderBy('name')->get(); // lấy tất cả danh mục sắp xếp theo tên

        $products = Product::with('category')
            ->withCount('orders')
            ->when($categoryId !== '', function ($query) use ($categoryId): void {
                $query->where('category_id', (int) $categoryId);
            }) 

            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($q) use ($search): void {
                    $numericSearch = ltrim($search, '#');
                    if ($numericSearch !== '' && is_numeric($numericSearch)) {
                        $q->where('id', (int) $numericSearch);
                    }

                    $q->orWhere('name', 'like', "%{$search}%");
                });
            })
            ->orderBy('id', 'desc')
            ->paginate(10)
            ->withQueryString();//giữ lại toàn bộ tham số trên URL hiện tại khi chuyển trang phân trang 

        return view('products.index', compact('products', 'categories', 'search', 'categoryId'));
    }

    public function create(): View
    {
        $categories = Category::orderBy('name')->get();

        return view('products.create', compact('categories'));
    }

    public function store(Request $request): RedirectResponse //Kiểu dữ liệu trả về, ở đây là chuyển hướng trang
    {// thêm sản phẩm
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'category_id' => ['nullable', 'exists:categories,id'], //nếu có thì phải tồn tại trong bảng categories
            'price' => ['required', 'numeric', 'min:0'],
            'quantity' => ['required', 'integer', 'min:0'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);

        if ($request->hasFile('image')) {
            $validated['image'] = $request->file('image')->store('products', 'public'); // lấy ảnh lưu vào storage/app/public/products và trả về link ảnh
        }

        Product::create($validated);// tạo bản ghi trong db rồi lưu giá trị(ảnh) trong database (chỉ lưu link)

        return redirect()->route('products.index')->with('success', 'Product created successfully');
    }
// route model binding nè
    public function edit(Product $product): View // hiển thị trang chỉnh sửa
    {
        $categories = Category::orderBy('name')->get();

        return view('products.edit', compact('product', 'categories'));
    }

    public function update(Request $request, Product $product): RedirectResponse
    {//cập nhật sản phẩm 
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'category_id' => ['nullable', 'exists:categories,id'],
            'price' => ['required', 'numeric', 'min:0'],
            'quantity' => ['required', 'integer', 'min:0'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);

        if ($request->hasFile('image')) {
            if ($product->image) {
                Storage::disk('public')->delete($product->image);
            }
            $validated['image'] = $request->file('image')->store('products', 'public');// gấn link ảnh mới vào 
        }

        $product->update($validated);// cập nhật thông tin sản phẩm( cập nhật bản ghi đang tồn tại)

        return redirect()->route('products.index')->with('success', 'Product updated successfully');
    }

    public function destroy(Product $product): RedirectResponse
    {
        if ($product->orders()->exists()) { // có đơn hàng nào liên quan đến sản phẩm không
            return redirect()
                ->route('products.index')
                ->with('error', 'Không thể xóa sản phẩm đã tồn tại trong đơn hàng.');
        }

        if ($product->image) {
            Storage::disk('public')->delete($product->image);// xóa ảnh trong storage/app/public/products
        }

        $product->delete();// xóa bản ghi trong db

        return redirect()->route('products.index')->with('success', 'Product deleted successfully');
    }
}
