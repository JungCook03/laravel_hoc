@extends('layouts.app')

@section('content')
    <x-common.page-breadcrumb pageTitle="My Orders" />

    <div class="space-y-6">
        @session('success')
            <x-ui.alert variant="success">
                {{ $value }}
            </x-ui.alert>
        @endsession

        @session('error')
            <x-ui.alert variant="error">
                {{ $value }}
            </x-ui.alert>
        @endsession

        {{-- Thanh tìm kiếm, lọc trạng thái & nút đặt hàng mới --}}
        <div class="flex flex-col gap-3 rounded-xl border border-gray-200 bg-white p-4 sm:flex-row sm:items-center sm:justify-between dark:border-gray-800 dark:bg-white/[0.03]">
            <form action="{{ route('my-orders.index') }}" method="GET" class="flex flex-1 flex-col gap-3 sm:flex-row sm:items-center">
                <input type="text" name="search" value="{{ $search ?? '' }}"
                    placeholder="Tìm theo mã đơn (#12)..."
                    class="h-10 flex-1 rounded-lg border border-gray-300 bg-transparent px-3.5 text-sm text-gray-800 placeholder:text-gray-400 focus:outline-hidden dark:border-gray-700 dark:bg-gray-900 dark:text-white/90" />

                <select name="status"
                    class="h-10 rounded-lg border border-gray-300 bg-transparent px-3.5 text-sm text-gray-800 dark:border-gray-700 dark:bg-gray-900 dark:text-white/90">
                    <option value="">Tất cả trạng thái</option>
                    <option value="pending" {{ ($status ?? '') === 'pending' ? 'selected' : '' }}>Pending</option>
                    <option value="completed" {{ ($status ?? '') === 'completed' ? 'selected' : '' }}>Completed</option>
                    <option value="cancelled" {{ ($status ?? '') === 'cancelled' ? 'selected' : '' }}>Cancelled</option>
                </select>

                <div class="flex items-center gap-2">
                    <button type="submit"
                        class="bg-brand-500 hover:bg-brand-600 h-10 rounded-lg px-4 text-sm font-medium text-white transition">
                        Lọc
                    </button>
                    @if (!empty($search) || !empty($status))
                        <a href="{{ route('my-orders.index') }}"
                            class="inline-flex h-10 items-center rounded-lg border border-gray-300 bg-white px-4 text-sm font-medium text-gray-700 transition hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-400">
                            Xóa lọc
                        </a>
                    @endif
                </div>
            </form>

            <a href="{{ route('my-orders.create') }}"
                class="bg-brand-500 hover:bg-brand-600 inline-flex h-10 items-center justify-center rounded-lg px-4 text-sm font-medium text-white transition">
                + Đặt hàng mới
            </a>
        </div>

        <div class="overflow-hidden rounded-xl border border-gray-200 bg-white dark:border-gray-800 dark:bg-white/[0.03]">
            <div class="max-w-full overflow-x-auto custom-scrollbar">
                <table class="w-full min-w-[850px]">
                    <thead>
                        <tr class="border-b border-gray-100 dark:border-gray-800">
                            <th class="px-5 py-3 text-left sm:px-6">
                                <p class="font-medium text-gray-500 text-theme-xs dark:text-gray-400">Mã đơn</p>
                            </th>
                            <th class="px-5 py-3 text-left sm:px-6">
                                <p class="font-medium text-gray-500 text-theme-xs dark:text-gray-400">Số sản phẩm</p>
                            </th>
                            <th class="px-5 py-3 text-left sm:px-6">
                                <p class="font-medium text-gray-500 text-theme-xs dark:text-gray-400">Tổng tiền</p>
                            </th>
                            <th class="px-5 py-3 text-left sm:px-6">
                                <p class="font-medium text-gray-500 text-theme-xs dark:text-gray-400">Trạng thái</p>
                            </th>
                            <th class="px-5 py-3 text-left sm:px-6">
                                <p class="font-medium text-gray-500 text-theme-xs dark:text-gray-400">Thời gian đặt</p>
                            </th>
                            <th class="px-5 py-3 text-left sm:px-6">
                                <p class="font-medium text-gray-500 text-theme-xs dark:text-gray-400">Hành động</p>
                            </th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($orders as $order)
                            <tr class="border-b border-gray-100 dark:border-gray-800">
                                <td class="px-5 py-4 sm:px-6">
                                    <a href="{{ route('my-orders.show', $order) }}" class="font-medium text-brand-500 hover:underline">
                                        #{{ $order->id }}
                                    </a>
                                </td>
                                <td class="px-5 py-4 sm:px-6">
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-blue-50 text-blue-700 dark:bg-blue-900/30 dark:text-blue-300">
                                        {{ $order->products_count }} sản phẩm
                                    </span>
                                </td>
                                <td class="px-5 py-4 sm:px-6">
                                    <p class="font-medium text-gray-800 dark:text-white/90">
                                        {{ number_format($order->total_price) }} đ
                                    </p>
                                    <p class="text-xs text-gray-500 dark:text-gray-400">
                                        {{ strtoupper($order->payment_method ?? 'cod') }} •
                                        @if ($order->payment_status === 'paid')
                                            <span class="text-green-600">Đã TT</span>
                                        @elseif ($order->payment_status === 'refunded')
                                            <span class="text-purple-600">Hoàn tiền</span>
                                        @else
                                            <span class="text-yellow-600">Chưa TT</span>
                                        @endif
                                    </p>
                                </td>
                                <td class="px-5 py-4 sm:px-6">
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium {{ $order->statusColor() }}">
                                        {{ ucfirst($order->status) }}
                                    </span>
                                </td>
                                <td class="px-5 py-4 sm:px-6">
                                    <p class="text-gray-500 text-theme-sm dark:text-gray-400">
                                        {{ $order->created_at?->format('d/m/Y H:i') }}
                                    </p>
                                </td>
                                <td class="px-5 py-4 sm:px-6">
                                    <div class="flex items-center gap-2">
                                        <a href="{{ route('my-orders.show', $order) }}"
                                            title="Xem chi tiết"
                                            class="inline-flex items-center justify-center rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm font-medium text-gray-700 shadow-theme-xs transition hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-400 dark:hover:bg-white/[0.03]">
                                            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                                <path d="M2 12s3-7 10-7 10 7 10 7-3 7-10 7-10-7-10-7Z"/>
                                                <circle cx="12" cy="12" r="3"/>
                                            </svg>
                                        </a>

                                        @if ($order->status === 'pending' && $order->payment_status !== 'paid')
                                            <a href="{{ route('my-orders.pay', $order) }}"
                                                class="inline-flex items-center justify-center rounded-lg border border-brand-200 bg-brand-50 px-3 py-2 text-xs font-medium text-brand-600 transition hover:bg-brand-100 dark:border-brand-900/50 dark:bg-brand-900/20 dark:text-brand-400">
                                                Thanh toán
                                            </a>
                                        @endif

                                        @if ($order->status === 'pending')
                                            <form action="{{ route('my-orders.cancel', $order) }}" method="POST"
                                                onsubmit="return confirm('Bạn có chắc muốn hủy đơn hàng #{{ $order->id }} không?');">
                                                @csrf
                                                @method('PATCH')
                                                <button type="submit" title="Hủy đơn hàng"
                                                    class="inline-flex items-center justify-center rounded-lg border border-red-200 bg-white px-3 py-2 text-xs font-medium text-red-600 shadow-theme-xs transition hover:bg-red-50 dark:border-red-900/50 dark:bg-gray-800 dark:text-red-400 dark:hover:bg-red-900/20">
                                                    Hủy đơn
                                                </button>
                                            </form>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-5 py-8 text-center">
                                    <p class="text-gray-500 dark:text-gray-400">Bạn chưa có đơn hàng nào.</p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        @if ($orders->hasPages())
            <div class="mt-4">
                {{ $orders->links() }}
            </div>
        @endif
    </div>
@endsection
