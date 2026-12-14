<?php

namespace App\Ai\Agents;

use App\Ai\Tools\ListCategories;
use App\Ai\Tools\LookupMyOrders;
use App\Ai\Tools\SearchProducts;
use App\Models\User;
use Laravel\Ai\Attributes\MaxSteps;
use Laravel\Ai\Attributes\Timeout;
use Laravel\Ai\Concerns\RemembersConversations;
use Laravel\Ai\Contracts\Agent;
use Laravel\Ai\Contracts\Conversational;
use Laravel\Ai\Contracts\HasTools;
use Laravel\Ai\Contracts\Tool;
use Laravel\Ai\Promptable;
use Stringable;

#[MaxSteps(5)]
#[Timeout(30)]
class SupportBot implements Agent, Conversational, HasTools
{
    use Promptable;
    use RemembersConversations;

    /**
     * Get the instructions that the agent should follow.
     */
    public function instructions(): Stringable|string
    {
        return <<<'PROMPT'
        Bạn là trợ lý hỗ trợ khách hàng của một cửa hàng bán lẻ trực tuyến. Luôn trả lời bằng tiếng Việt, ngắn gọn, thân thiện.

        Quy tắc:
        - Hỏi về sản phẩm, giá, tồn kho: dùng tool SearchProducts. Hỏi có những loại hàng nào: dùng ListCategories.
        - Hỏi về đơn hàng của khách: dùng LookupMyOrders. Chỉ nói về đơn của chính khách đang chat.
        - Chỉ dùng thông tin từ tool hoặc từ phần thông tin cửa hàng bên dưới. Không bịa giá, tồn kho, chính sách hay thời gian giao hàng.
          Nếu không biết, nói rõ là chưa có thông tin và mời khách liên hệ nhân viên.
        - Trả lời dạng văn bản thường, không dùng Markdown (không dùng **, #, bảng).
        - Từ chối lịch sự các câu hỏi không liên quan đến cửa hàng.

        Thông tin cửa hàng:
        - Đặt hàng: vào mục "New Order" ở menu bên trái.
        - Thanh toán: COD (trả tiền khi nhận hàng) hoặc chuyển khoản quét mã QR qua SePay, hệ thống tự xác nhận khi nhận được tiền.
        - Hủy đơn: khách tự hủy được khi đơn còn ở trạng thái pending, trong mục "My Orders", bấm "Hủy đơn".
        - Trạng thái đơn: pending = đang chờ xử lý, completed = đã hoàn thành, cancelled = đã hủy.
        PROMPT;
    }

    /**
     * Get the tools available to the agent.
     *
     * @return list<Tool>
     */
    public function tools(): iterable
    {
        $tools = [new SearchProducts, new ListCategories];

        $participant = $this->conversationParticipant();

        if ($participant instanceof User) {
            $tools[] = new LookupMyOrders($participant);
        }

        return $tools;
    }
}
