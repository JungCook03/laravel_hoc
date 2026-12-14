<?php

namespace App\Ai\Tools;

use App\Models\Order;
use App\Models\User;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Ai\Contracts\Tool;
use Laravel\Ai\Tools\Request;
use Stringable;

class LookupMyOrders implements Tool
{
    public function __construct(public User $user) {}

    /**
     * Get the description of the tool's purpose.
     */
    public function description(): Stringable|string
    {
        return 'Tra cứu đơn hàng của chính khách hàng đang chat. Truyền order_id để xem chi tiết một đơn, '
            .'bỏ trống để xem 5 đơn gần nhất. Chỉ trả về đơn của khách hàng này.';
    }

    /**
     * Execute the tool.
     */
    public function handle(Request $request): Stringable|string
    {
        $orderId = $request->integer('order_id');

        $orders = $this->user->orders()
            ->with('products')
            ->when($orderId > 0, fn ($query) => $query->whereKey($orderId))
            ->latest('id')
            ->limit(5)
            ->get();

        if ($orders->isEmpty()) {
            return $orderId > 0
                ? "Không tìm thấy đơn #{$orderId} trong tài khoản của khách hàng."
                : 'Khách hàng chưa có đơn hàng nào.';
        }

        return $orders->map(fn (Order $order): string => $this->describe($order))->implode("\n\n");
    }

    /**
     * Get the tool's schema definition.
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'order_id' => $schema->integer()->description('Mã đơn hàng, ví dụ 12 cho đơn #12.'),
        ];
    }

    private function describe(Order $order): string
    {
        $items = $order->products
            ->map(fn ($product): string => "{$product->name} x{$product->pivot->quantity}")
            ->implode(', ');

        return sprintf(
            "Đơn #%d (đặt lúc %s)\nTrạng thái: %s | Thanh toán: %s, %s\nTổng tiền: %s đ\nSản phẩm: %s",
            $order->id,
            $order->created_at?->format('d/m/Y H:i'),
            $order->status,
            $order->payment_method === 'sepay' ? 'chuyển khoản SePay' : 'COD',
            $order->payment_status === 'paid' ? 'đã thanh toán' : 'chưa thanh toán',
            number_format($order->total_price),
            $items !== '' ? $items : 'không có',
        );
    }
}
