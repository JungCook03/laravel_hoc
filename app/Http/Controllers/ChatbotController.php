<?php

namespace App\Http\Controllers;

use App\Ai\Agents\SupportBot;
use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Laravel\Ai\Contracts\ConversationStore;
use Laravel\Ai\Models\Conversation;
use Laravel\Ai\Models\ConversationMessage;
use Throwable;

class ChatbotController extends Controller
{
    /**
     * Load the current user's latest conversation so the widget can show it again.
     */
    public function history(Request $request, ConversationStore $store): JsonResponse
    {
        $user = $request->user();

        $conversationId = $store->latestConversationId(
            Conversation::participantType($user),
            Conversation::participantKey($user),
            SupportBot::class,
        );

        if ($conversationId === null) {
            return response()->json(['messages' => []]);
        }

        $messages = ConversationMessage::query()
            ->where('conversation_id', $conversationId)
            ->whereIn('role', ['user', 'assistant'])
            ->where('content', '!=', '')
            ->orderByDesc('id')
            ->limit(50)
            ->get(['role', 'content'])
            ->reverse()
            ->map(fn (ConversationMessage $message): array => [
                'sender' => $message->role === 'user' ? 'user' : 'bot',
                'text' => $message->content,
            ])
            ->values();

        return response()->json(['messages' => $messages]);
    }

    /**
     * Answer a customer message with the AI agent, falling back to keyword replies when the AI is unavailable.
     */
    public function ask(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'message' => ['required', 'string', 'max:500'],
            'new_conversation' => ['sometimes', 'boolean'],
        ]);

        $message = trim($validated['message']);
        $user = $request->user();

        if (blank(config('ai.providers.'.config('ai.default').'.key'))) {
            return response()->json(['reply' => $this->ruleBasedReply($message), 'fallback' => true]);
        }

        try {
            $agent = SupportBot::make();

            $request->boolean('new_conversation')
                ? $agent->forUser($user)
                : $agent->continueLastConversation($user);

            $response = $agent->prompt($message);

            return response()->json(['reply' => $response->text]);
        } catch (Throwable $exception) {
            report($exception);

            return response()->json(['reply' => $this->ruleBasedReply($message), 'fallback' => true]);
        }
    }

    /**
     * Keyword-based answers used when the AI provider cannot be reached.
     */
    private function ruleBasedReply(string $rawMessage): string
    {
        $msg = mb_strtolower($rawMessage, 'UTF-8');

        if (str_contains($msg, 'đơn') || str_contains($msg, 'order') || preg_match('/#\d+/', $msg)) {
            return $this->orderReply($msg);
        }

        if (str_contains($msg, 'danh mục') || str_contains($msg, 'category') || str_contains($msg, 'loại')) {
            $categories = Category::withCount('products')->get();

            if ($categories->isEmpty()) {
                return 'Hiện tại cửa hàng chưa tạo danh mục sản phẩm nào.';
            }

            $list = $categories->map(fn (Category $c): string => "• {$c->name} ({$c->products_count} SP)")->implode("\n");

            return "Các danh mục hiện có tại cửa hàng:\n{$list}";
        }

        if (str_contains($msg, 'sản phẩm') || str_contains($msg, 'giá') || str_contains($msg, 'mua') || str_contains($msg, 'hàng')) {
            return $this->productReply($msg);
        }

        if (str_contains($msg, 'thanh toán') || str_contains($msg, 'sepay') || str_contains($msg, 'qr') || str_contains($msg, 'pay')) {
            return "Cửa hàng hỗ trợ 2 hình thức thanh toán:\n• COD: Thanh toán khi nhận hàng.\n• Chuyển khoản QR (SePay): Quét mã VietQR theo đúng số tiền đơn hàng, hệ thống tự động xác nhận.";
        }

        if (str_contains($msg, 'hủy') || str_contains($msg, 'cancel')) {
            return 'Bạn có thể tự hủy đơn hàng khi đơn đang ở trạng thái Pending bằng cách vào My Orders → bấm nút Hủy đơn. Hệ thống sẽ tự động hoàn lại tồn kho.';
        }

        return "Xin chào! Mình là trợ lý hỗ trợ khách hàng.\nBạn có thể hỏi mình về:\n• Xem sản phẩm đang bán & giá\n• Kiểm tra đơn hàng của bạn (hoặc gõ #mã_đơn)\n• Thanh toán trực tuyến hoặc Hủy đơn";
    }

    private function orderReply(string $msg): string
    {
        if (preg_match('/#?(\d+)/', $msg, $matches)) {
            $order = Order::where('user_id', auth()->id())
                ->where('id', (int) $matches[1])
                ->first();

            if ($order) {
                $paymentText = $order->payment_status === 'paid' ? 'Đã thanh toán' : 'Chưa thanh toán';

                return "Đơn hàng #{$order->id} của bạn hiện đang ở trạng thái {$order->status}. Tổng tiền: ".number_format($order->total_price)." đ ({$paymentText}).";
            }

            return "Mình không tìm thấy đơn hàng #{$matches[1]} trong tài khoản của bạn.";
        }

        $recentOrders = Order::where('user_id', auth()->id())
            ->latest('id')
            ->limit(3)
            ->get();

        if ($recentOrders->isEmpty()) {
            return 'Bạn chưa có đơn hàng nào. Bạn có thể vào mục New Order ở menu bên trái để đặt hàng ngay!';
        }

        $lines = $recentOrders->map(
            fn (Order $o): string => "• Đơn #{$o->id}: {$o->status} — ".number_format($o->total_price).' đ'
        )->implode("\n");

        return "Đây là 3 đơn hàng gần nhất của bạn:\n{$lines}\n\nBạn có thể gõ #mã_đơn (ví dụ #1) để xem chi tiết.";
    }

    private function productReply(string $msg): string
    {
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
            return 'Hiện tại các sản phẩm đều đang tạm hết hàng. Vui lòng quay lại sau nhé!';
        }

        $lines = $products->map(
            fn (Product $p): string => "• {$p->name}: ".number_format($p->price)." đ (Còn {$p->quantity})"
        )->implode("\n");

        return "Một số sản phẩm đang có sẵn:\n{$lines}\n\nBạn vào mục New Order để đặt mua nhé!";
    }
}
