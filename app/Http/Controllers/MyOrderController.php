<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\Product;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
class MyOrderController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->input('search', ''));
        $status = (string) $request->input('status', '');

        // Triệt tiêu lỗi N+1
        $orders = Order::where('user_id', auth()->id())
            ->withCount('products') // đếm số sản phẩm trong đơn
            ->when($status !== '' && in_array($status, ['pending', 'completed', 'cancelled'], true), function ($query) use ($status) {
                $query->where('status', $status);
            })
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($q) use ($search) {
                    $numericSearch = ltrim($search, '#');
                    if ($numericSearch !== '' && is_numeric($numericSearch)) {
                        $q->where('id', (int) $numericSearch);
                    }
                });
            })
            ->orderBy('id', 'desc') // Đơn mới nhất lên đầu
            ->paginate(10)
            ->withQueryString();

        return view('my-orders.index', compact('orders', 'search', 'status'));
    }
    public function cancel(Order $order): RedirectResponse
    {
        abort_if($order->user_id !== auth()->id(), 403);

        $cancelled = DB::transaction(function () use ($order): bool {
            $lockedOrder = Order::lockForUpdate()->findOrFail($order->id);
            if ($lockedOrder->status !== 'pending') {
                return false;
            }
            $lockedOrder->load('products');
            foreach ($lockedOrder->products as $product) {
                $product->increment('quantity', $product->pivot->quantity);
            }
            $lockedOrder->update([
                'status' => 'cancelled',
                'payment_status' => $lockedOrder->payment_status === 'paid' ? 'refunded' : $lockedOrder->payment_status,
            ]);
            return true;
        });
        if (! $cancelled) {
            return back()->with('error', 'Chỉ có thể hủy đơn đang chờ xử lý.');
        }

        return redirect()->route('my-orders.index')->with('success', 'Đã hủy đơn hàng.');
    }

    public function show(Order $order): View
    {
        abort_if($order->user_id !== auth()->id(), 403);
        $order->load(['user', 'products']); // nạp thông tin khách và sản phẩm cùng dữ liệu trong bảng trung gian

        return view('my-orders.show', compact('order'));
    }
    public function create(): View
    {
        $products = Product::where('quantity', '>', 0)->orderBy('name')->get();
        return view('my-orders.create', compact('products'));
    }
    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'product_id' => 'required|exists:products,id',
            'quantity' => 'required|integer|min:1',
            'payment_method' => 'required|in:cod,sepay',
        ]);

        $order = DB::transaction(function () use ($request): Order {
            $product = Product::lockForUpdate()->findOrFail($request->product_id);
            if ($product->quantity < $request->quantity) {
                throw ValidationException::withMessages(['quantity' => 'Số lượng không đủ']);
            }

            $order = Order::create([
                'user_id' => auth()->id(),
                'total_price' => $product->price * $request->quantity,
                'status' => 'pending',
                'payment_method' => $request->payment_method,
                'payment_status' => 'unpaid',
            ]);

            $order->products()->attach($product->id, [
                'quantity' => $request->quantity,
                'price' => $product->price,
            ]);
            $product->decrement('quantity', $request->quantity);

            return $order;
        });

        if ($order->payment_method === 'sepay') {
            return redirect()->route('my-orders.pay', $order);
        }

        return redirect()->route('my-orders.index')->with('success', 'Đặt hàng COD thành công (thanh toán khi nhận hàng).');
    }

    public function pay(Order $order): View|RedirectResponse
    {
        abort_if($order->user_id !== auth()->id(), 403);

        if ($order->payment_status === 'paid' || $order->status === 'cancelled') {
            return redirect()->route('my-orders.show', $order);
        }

        if ($order->payment_method !== 'sepay') {
            $order->update(['payment_method' => 'sepay']);
        }

        $bankCode = (string) config('services.sepay.bank_code', 'MB');
        $accountNumber = (string) config('services.sepay.account_number', '0000123456789');
        $accountName = (string) config('services.sepay.account_name', 'CUA HANG DEMO');
        $transferContent = 'DH' . $order->id;
        $amount = (int) round((float) $order->total_price);

        $qrUrl = 'https://qr.sepay.vn/img?' . http_build_query([
            'bank' => $bankCode,
            'acc' => $accountNumber,
            'template' => 'compact',
            'amount' => $amount,
            'des' => $transferContent,
        ]);

        return view('my-orders.payment', compact(
            'order',
            'qrUrl',
            'bankCode',
            'accountNumber',
            'accountName',
            'transferContent',
            'amount'
        ));
    }

    public function paymentStatus(Order $order): JsonResponse
    {
        abort_if($order->user_id !== auth()->id(), 403);

        return response()->json([
            'payment_status' => $order->payment_status,
            'paid_at' => $order->paid_at?->format('d/m/Y H:i:s'),
            'transaction_id' => $order->payment_transaction_id,
        ]);
    }

    public function simulateSePay(Order $order): RedirectResponse
    {
        abort_if($order->user_id !== auth()->id(), 403);

        if ($order->status === 'cancelled') {
            return redirect()->route('my-orders.show', $order)->with('error', 'Đơn hàng đã bị hủy, không thể thanh toán.');
        }

        DB::transaction(function () use ($order): void {
            $lockedOrder = Order::lockForUpdate()->findOrFail($order->id);
            if ($lockedOrder->payment_status !== 'paid') {
                $lockedOrder->update([
                    'payment_method' => 'sepay',
                    'payment_status' => 'paid',
                    'payment_transaction_id' => 'SEPAY_TEST_' . $lockedOrder->id . '_' . now()->format('His'),
                    'paid_at' => now(),
                ]);
            }
        });

        return redirect()->route('my-orders.show', $order)->with('success', "Đã nhận thanh toán SePay Test Mode cho đơn #{$order->id}!");
    }

    public function paymentReturn(Request $request, Order $order): RedirectResponse
    {
        abort_if($order->user_id !== auth()->id(), 403);

        if ($request->input('result') === 'cancel') {
            return redirect()->route('my-orders.show', $order)->with('error', 'Bạn đã tạm dừng thanh toán. Có thể thanh toán lại bất kỳ lúc nào.');
        }

        return redirect()->route('my-orders.show', $order);
    }
}
