<?php

namespace App\Http\Controllers;

use App\Models\Order;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class SePayWebhookController extends Controller
{
    public function handle(Request $request): JsonResponse
    {
        $configuredApiKey = (string) config('services.sepay.api_key', '');
        if ($configuredApiKey !== '') {
            $authHeader = (string) $request->header('Authorization', '');
            if (! hash_equals('Apikey ' . $configuredApiKey, $authHeader)) {
                return response()->json(['success' => false, 'message' => 'Unauthorized'], 401);
            }
        }

        $data = $request->json()->all();
        if (empty($data)) {
            $data = $request->all();
        }

        Log::info('SePay Webhook Received:', $data);

        $transferType = (string) ($data['transferType'] ?? '');
        if ($transferType !== 'in') {
            return response()->json(['success' => true], 200);
        }

        $amount = (float) ($data['transferAmount'] ?? 0);
        $code = (string) ($data['code'] ?? '');
        $content = (string) ($data['content'] ?? '');
        $transactionRef = (string) ($data['referenceCode'] ?? $data['id'] ?? '');

        $orderId = null;
        if (preg_match('/DH(\d+)/i', $code . ' ' . $content, $matches)) {
            $orderId = (int) $matches[1];
        }

        if (! $orderId) {
            return response()->json(['success' => true, 'message' => 'Order code not found'], 200);
        }

        DB::transaction(function () use ($orderId, $amount, $transactionRef): void {
            $order = Order::lockForUpdate()->find($orderId);

            if (! $order || $order->status === 'cancelled') {
                return;
            }

            // Idempotency: nếu đã thanh toán rồi thì bỏ qua
            if ($order->payment_status === 'paid') {
                return;
            }

            if ($amount >= (float) $order->total_price) {
                $order->update([
                    'payment_method' => 'sepay',
                    'payment_status' => 'paid',
                    'payment_transaction_id' => $transactionRef !== '' ? $transactionRef : ('SEPAY_' . $order->id),
                    'paid_at' => now(),
                ]);
            }
        });

        return response()->json(['success' => true], 200);
    }
}
