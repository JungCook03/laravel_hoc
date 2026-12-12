<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ChatbotController extends Controller
{
    public function ask(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'message' => ['required', 'string', 'max:500'],
        ]);

        $rawMessage = trim($validated['message']);
        $msg = mb_strtolower($rawMessage, 'UTF-8');

        // 1. Tra cứu đơn hàng của người dùng hiện tại
        if (str_contains($msg, 'đơn') || str_contains($msg, 'order') || preg_match('/#\d+/', $msg)) {
            if (preg_match('/#?(\d+)/', $msg, $matches)) {
                $order = Order::where('user_id', auth()->id())
                    ->where('id', (int) $matches[1])
                    ->first();

                if ($order) {
                    $paymentText = $order->payment_status === 'paid' ? 'Đã thanh toán' : 'Chưa thanh toán';

                    return response()->json([
                        'reply' => "Đơn hàng #{$order->id} của bạn hiện đang ở trạng thái **{$order->status}**. Tổng tiền: " . number_format($order->total_price) . " đ ({$paymentText}).",
                    ]);
                }

                return response()->json([
                    'reply' => "Mình không tìm thấy đơn hàng #{$matches[1]} trong tài khoản của bạn.",
                ]);
            }

            $recentOrders = Order::where('user_id', auth()->id())
                ->latest('id')
                ->limit(3)
                ->get();

            if ($recentOrders->isEmpty()) {
                return response()->json([
                    'reply' => 'Bạn chưa có đơn hàng nào. Bạn có thể vào mục **New Order** ở menu bên trái để đặt hàng ngay!',
                ]);
            }

            $lines = $recentOrders->map(
                fn (Order $o): string => "• Đơn #{$o->id}: {$o->status} — " . number_format($o->total_price) . ' đ'
            )->implode("\n");

            return response()->json([
                'reply' => "Đây là 3 đơn hàng gần nhất của bạn:\n{$lines}\n\nBạn có thể gõ `#mã_đơn` (ví dụ `#1`) để xem chi tiết.",
            ]);
        }

        // 2. Hỏi về danh mục
        if (str_contains($msg, 'danh mục') || str_contains($msg, 'category') || str_contains($msg, 'loại')) {
            $categories = Category::withCount('products')->get();
            if ($categories->isEmpty()) {
                return response()->json([
                    'reply' => 'Hiện tại cửa hàng chưa tạo danh mục sản phẩm nào.',
                ]);
            }

            $list = $categories->map(fn (Category $c): string => "• {$c->name} ({$c->products_count} SP)")->implode("\n");

            return response()->json([
                'reply' => "Các danh mục hiện có tại cửa hàng:\n{$list}",
            ]);
        }

        // 3. Hỏi về sản phẩm / giá / còn hàng
        if (str_contains($msg, 'sản phẩm') || str_contains($msg, 'giá') || str_contains($msg, 'mua') || str_contains($msg, 'hàng')) {
            $keywords = array_filter(
                explode(' ', preg_replace('/[^\p{L}\p{N}\s]/u', ' ', $msg)),
                fn (string $w): bool => mb_strlen($w, 'UTF-8') >= 2 && ! in_array($w, ['sản', 'phẩm', 'giá', 'bao', 'nhiêu', 'mua', 'còn', 'hàng', 'xem', 'cho', 'tôi', 'hỏi'], true)
            );

            $query = Product::where('quantity', '>', 0);
            if (! empty($keywords)) {
                $query->where(function ($q) use ($keywords): void {
                    foreach ($keywords as $word) {
                        $q->orWhere('name', 'like', "%{$word}%");
                    }
                });
            }

            $products = $query->orderBy('id', 'desc')->limit(5)->get();

            if ($products->isEmpty()) {
                $products = Product::where('quantity', '>', 0)->orderBy('id', 'desc')->limit(5)->get();
            }

            if ($products->isEmpty()) {
                return response()->json([
                    'reply' => 'Hiện tại các sản phẩm đều đang tạm hết hàng. Vui lòng quay lại sau nhé!',
                ]);
            }

            $lines = $products->map(
                fn (Product $p): string => "• {$p->name}: " . number_format($p->price) . " đ (Còn {$p->quantity})"
            )->implode("\n");

            return response()->json([
                'reply' => "Một số sản phẩm đang có sẵn:\n{$lines}\n\nBạn vào mục **New Order** để đặt mua nhé!",
            ]);
        }

        // 4. Hỏi về thanh toán / hủy đơn
        if (str_contains($msg, 'thanh toán') || str_contains($msg, 'sepay') || str_contains($msg, 'qr') || str_contains($msg, 'pay')) {
            return response()->json([
                'reply' => "Cửa hàng hỗ trợ 2 hình thức thanh toán:\n• **COD**: Thanh toán khi nhận hàng.\n• **Chuyển khoản QR (SePay)**: Quét mã VietQR động theo đúng số tiền đơn hàng, tự động xác nhận qua Webhook.",
            ]);
        }

        if (str_contains($msg, 'hủy') || str_contains($msg, 'cancel')) {
            return response()->json([
                'reply' => 'Bạn có thể tự hủy đơn hàng khi đơn đang ở trạng thái **Pending** bằng cách vào **My Orders** → bấm nút **Hủy đơn**. Hệ thống sẽ tự động hoàn lại tồn kho.',
            ]);
        }

        // 5. Mặc định
        return response()->json([
            'reply' => "Xin chào! Mình là trợ lý hỗ trợ khách hàng.\nBạn có thể hỏi mình về:\n• **Xem sản phẩm** đang bán & giá\n• **Kiểm tra đơn hàng** của bạn (hoặc gõ `#mã_đơn`)\n• **Thanh toán trực tuyến** hoặc **Hủy đơn**",
        ]);
    }
}
