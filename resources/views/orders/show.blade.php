@extends('layouts.app')

@section('content')
    <x-common.page-breadcrumb pageTitle="Order Details #{{ $order->id }}" />

    <div class="space-y-6">
        {{-- 1. Thông tin chung --}}
        <div class="rounded-xl border border-gray-200 bg-white p-6 dark:border-gray-800 dark:bg-white/[0.03]">
            <h3 class="text-lg font-semibold text-gray-800 dark:text-white/90 mb-4">Thông tin đơn hàng</h3>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4 text-sm">
                <p><span class="text-gray-500">Khách hàng:</span> <strong class="text-gray-800 dark:text-white/90">{{ $order->user?->name }}</strong> ({{ $order->user?->email }})</p>
                <p><span class="text-gray-500">Ngày đặt:</span> {{ $order->created_at?->format('d/m/Y H:i') }}</p>
                <p><span class="text-gray-500">Trạng thái:</span> 
                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium {{ $order->statusColor() }}">
                        {{ ucfirst($order->status) }}
                    </span>
                </p>
                <p><span class="text-gray-500">Tổng tiền đơn:</span> <strong class="text-brand-500 text-base">
                    {{ number_format($order->total_price) }} đ</strong></p>
                <p><span class="text-gray-500">Thanh toán:</span>
                    <strong class="uppercase">{{ $order->payment_method ?? 'cod' }}</strong> —
                    @if ($order->payment_status === 'paid')
                        <span class="text-green-600 font-medium">Đã thanh toán</span>
                    @elseif ($order->payment_status === 'refunded')
                        <span class="text-purple-600 font-medium">Đã hoàn tiền</span>
                    @else
                        <span class="text-yellow-600 font-medium">Chưa thanh toán</span>
                    @endif
                    @if ($order->payment_transaction_id)
                        <span class="text-xs text-gray-400">({{ $order->payment_transaction_id }})</span>
                    @endif
                </p>
            </div>
        </div>

        {{-- Thông tin khách hàng --}}
        <div class="rounded-xl border border-gray-200 bg-white p-6 dark:border-gray-800 dark:bg-white/[0.03]">
            <div class="mb-4 flex items-center justify-between">
                <h3 class="text-lg font-semibold text-gray-800 dark:text-white/90">Thông tin khách hàng</h3>
                @if ($order->user && auth()->user()?->role === 'admin')
                    <a href="{{ route('users.show', $order->user) }}" class="text-sm font-medium text-brand-500 hover:underline">Xem hồ sơ khách hàng →</a>
                @endif
            </div>
            @if ($order->user)
                @php($profile = $order->user->profile)
                <div class="grid grid-cols-1 gap-4 text-sm md:grid-cols-2">
                    <p><span class="text-gray-500">Họ tên:</span> <strong class="text-gray-800 dark:text-white/90">{{ $profile?->full_name ?: $order->user->name }}</strong></p>
                    <p><span class="text-gray-500">Email:</span> {{ $order->user->email }}</p>
                    <p><span class="text-gray-500">Số điện thoại:</span> {{ $profile?->phone ?: 'Chưa cập nhật' }}</p>
                    <p><span class="text-gray-500">Địa chỉ:</span> {{ $profile?->address ?: 'Chưa cập nhật' }}</p>
                    <p><span class="text-gray-500">Tài khoản:</span>
                        @if ($order->user->is_active)
                            <span class="font-medium text-green-600">Đang hoạt động</span>
                        @else
                            <span class="font-medium text-red-600">Đã khóa</span>
                        @endif
                    </p>
                    <p><span class="text-gray-500">Ngày đăng ký:</span> {{ $order->user->created_at?->format('d/m/Y') }}</p>
                </div>
            @else
                <p class="text-sm text-gray-500">Khách hàng không còn tồn tại.</p>
            @endif
        </div>

        {{-- 2. Bảng danh sách sản phẩm trong đơn --}}
        <div class="overflow-hidden rounded-xl border border-gray-200 bg-white dark:border-gray-800 dark:bg-white/[0.03]">
            <div class="px-6 py-4 border-b border-gray-200 dark:border-gray-800">
                <h4 class="font-medium text-gray-800 dark:text-white/90">Sản phẩm trong đơn</h4>
            </div>
            <table class="w-full text-left">
                <thead class="border-b border-gray-100 dark:border-gray-800 text-xs text-gray-500 uppercase">
                    <tr>
                        <th class="px-6 py-3">Tên sản phẩm</th>
                        <th class="px-6 py-3">Đơn giá lúc mua</th>
                        <th class="px-6 py-3 text-center">Số lượng</th>
                        <th class="px-6 py-3 text-right">Thành tiền</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-gray-800 text-sm">
                    @forelse ($order->products as $product)
                        <tr>
                            <td class="px-6 py-4 font-medium text-gray-800 dark:text-white/90">{{ $product->name }}</td>
                            <td class="px-6 py-4">{{ number_format($product->pivot->price) }} đ</td>
                            <td class="px-6 py-4 text-center">{{ $product->pivot->quantity }}</td>
                            <td class="px-6 py-4 text-right font-medium text-gray-800 dark:text-white/90">
                                {{ number_format($product->pivot->price * $product->pivot->quantity) }} đ
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="px-6 py-4 text-center text-gray-500">Đơn hàng này chưa có sản phẩm.</td>
                        </tr>
                    @endforelse
                </tbody>
                @if ($order->products->isNotEmpty())
                    <tfoot class="border-t border-gray-200 dark:border-gray-700 bg-gray-50/50 dark:bg-white/[0.02] text-sm">
                        <tr>
                            <td colspan="2" class="px-6 py-4 font-medium text-gray-700 dark:text-gray-300">
                                Tổng cộng ({{ $order->products->count() }} sản phẩm)
                            </td>
                            <td class="px-6 py-4 text-center font-semibold text-gray-800 dark:text-white">
                                {{ $order->products->sum('pivot.quantity') }}
                            </td>
                            <td class="px-6 py-4 text-right font-bold text-brand-500 text-base">
                                {{ number_format($order->products->sum(fn($p) => $p->pivot->price * $p->pivot->quantity)) }} đ
                            </td>
                        </tr>
                    </tfoot>
                @endif
            </table>
        </div>

        <div>
            <a href="{{ route('orders.index') }}" class="inline-flex items-center px-4 py-2 border rounded-lg text-sm text-gray-700 hover:bg-gray-50 dark:text-gray-300 dark:border-gray-700">
                ← Quay lại danh sách
            </a>
        </div>
    </div>
@endsection