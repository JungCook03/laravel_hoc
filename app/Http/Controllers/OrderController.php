<?php

namespace App\Http\Controllers;

use App\Mail\OrderStatusUpdatedMail;
use App\Models\Order;
use App\Models\Product;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class OrderController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->input('search', ''));
        $status = (string) $request->input('status', '');
        $fromDate = (string) $request->input('from_date', '');
        $toDate = (string) $request->input('to_date', '');

        // Triệt tiêu lỗi N+1
        $orders = Order::with('user')
            ->withCount('products') // đếm số sản phẩm trong đơn
            ->when($status !== '' && in_array($status, ['pending', 'completed', 'cancelled'], true), function ($query) use ($status) {
                $query->where('status', $status);
            })
            ->when($fromDate !== '', function ($query) use ($fromDate) {
                $query->whereDate('created_at', '>=', $fromDate);
            })
            ->when($toDate !== '', function ($query) use ($toDate) {
                $query->whereDate('created_at', '<=', $toDate);
            })
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($q) use ($search) {
                    $numericSearch = ltrim($search, '#');
                    if ($numericSearch !== '' && is_numeric($numericSearch)) {
                        $q->where('id', (int) $numericSearch);
                    }

                    $q->orWhereHas('user', function ($userQuery) use ($search) {
                        $userQuery->where('name', 'like', "%{$search}%")
                            ->orWhere('email', 'like', "%{$search}%");
                    });
                });
            })
            ->orderBy('id', 'desc') // Đơn mới nhất lên đầu
            ->paginate(10)
            ->withQueryString();

        return view('orders.index', compact('orders', 'search', 'status', 'fromDate', 'toDate'));
    }

    public function edit(Order $order): View
    {
        $order->load(['user', 'products']);

        return view('orders.edit', compact('order'));
    }

    public function update(Request $request, Order $order): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', 'in:pending,completed,cancelled'],
            'quantities' => ['nullable', 'array'],
            'quantities.*' => ['integer', 'min:0'],
        ]);

        $quantities = $validated['quantities'] ?? [];
        $oldStatus = $order->status;

        DB::transaction(function () use ($order, $validated, $quantities): void {
            $lockedOrder = Order::lockForUpdate()->findOrFail($order->id);

            if ($lockedOrder->status !== 'pending') {
                throw ValidationException::withMessages([
                    'status' => 'Không thể chỉnh sửa đơn hàng đã hoàn thành hoặc đã hủy.',
                ]);
            }

            $lockedOrder->load('products');

            if ($validated['status'] === 'cancelled') {
                foreach ($lockedOrder->products as $product) {
                    $product->increment('quantity', $product->pivot->quantity);
                }

                $lockedOrder->update([
                    'status' => 'cancelled',
                    'payment_status' => $lockedOrder->payment_status === 'paid' ? 'refunded' : $lockedOrder->payment_status,
                ]);

                return;
            }

            $newTotalPrice = 0;
            $remainingProducts = 0;

            foreach ($lockedOrder->products as $product) {
                $oldQty = (int) $product->pivot->quantity;
                $newQty = array_key_exists($product->id, $quantities)
                    ? (int) $quantities[$product->id]
                    : $oldQty;

                $diff = $newQty - $oldQty;

                if ($diff !== 0) {
                    $lockedProduct = Product::lockForUpdate()->findOrFail($product->id);

                    if ($diff > 0) {
                        if ($lockedProduct->quantity < $diff) {
                            throw ValidationException::withMessages([
                                "quantities.{$product->id}" => "Sản phẩm '{$lockedProduct->name}' chỉ còn {$lockedProduct->quantity} trong kho.",
                            ]);
                        }
                        $lockedProduct->decrement('quantity', $diff);
                    } else {
                        $lockedProduct->increment('quantity', abs($diff));
                    }
                }

                if ($newQty === 0) {
                    $lockedOrder->products()->detach($product->id);
                } else {
                    if ($diff !== 0) {
                        $lockedOrder->products()->updateExistingPivot($product->id, [
                            'quantity' => $newQty,
                        ]);
                    }
                    $newTotalPrice += $newQty * (float) $product->pivot->price;
                    $remainingProducts++;
                }
            }

            if ($remainingProducts === 0 && $validated['status'] === 'completed') {
                throw ValidationException::withMessages([
                    'status' => 'Đơn hàng không còn sản phẩm nào, không thể chuyển sang Completed.',
                ]);
            }

            $updateData = [
                'status' => $validated['status'],
                'total_price' => $newTotalPrice,
            ];

            // Đơn COD chỉ thu tiền khi giao hàng hoàn tất
            if ($validated['status'] === 'completed' && $lockedOrder->payment_method === 'cod' && $lockedOrder->payment_status !== 'paid') {
                $updateData['payment_status'] = 'paid';
                $updateData['paid_at'] = now();
            }

            $lockedOrder->update($updateData);
        });
        // status mới khác cũ? đơn có user và user có email?
        // mỗi lần dùng fresh là lại chui xuống db rồi in ra tờ photo mới nhất
        if ($oldStatus !== $validated['status'] && $order->user?->email) {
            $freshOrder = $order->fresh(['user', 'products']); // lấy dữ liệu đơn hàng mới nhất
            if ($freshOrder) {// tồn tại không
                try {
                    Mail::to($freshOrder->user->email)->send(new OrderStatusUpdatedMail($freshOrder, $oldStatus)); // gửi mail với status mới
                } catch (\Throwable $e) {// bao gồm cả Exception và Error
                    Log::error('Send order status mail failed: '.$e->getMessage());

                    return redirect()
                        ->route('orders.index')
                        ->with('success', 'Order updated successfully (chưa gửi được email: kiểm tra cấu hình SMTP trong .env).');
                }
            }
        }

        return redirect()->route('orders.index')->with('success', 'Order updated successfully');
    }

    public function show(Order $order): View
    {
        $order->load(['user.profile', 'products']); // nạp thông tin khách (kèm profile) và sản phẩm cùng dữ liệu trong bảng trung gian

        return view('orders.show', compact('order'));
    }
}
