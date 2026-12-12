@extends('layouts.app')

@section('content')
    <x-common.page-breadcrumb pageTitle="Edit Order" />

    <div class="space-y-6">
        <div class="rounded-xl border border-gray-200 bg-white dark:border-gray-800 dark:bg-white/[0.03]">
            <div class="border-b border-gray-200 px-6 py-4 dark:border-gray-800">
                <h3 class="text-base font-medium text-gray-800 dark:text-white/90">
                    Edit Order #{{ $order->id }}
                </h3>
            </div>

            <form action="{{ route('orders.update', $order) }}" method="POST" class="p-6">
                @csrf
                @method('PUT')

                {{-- Thông tin khách hàng & tổng tiền (chỉ đọc) --}}
                <div class="mb-4 grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <p class="text-sm text-gray-500">Khách hàng:</p>
                        <p class="font-medium text-gray-800 dark:text-white/90">
                            {{ $order->user?->name }} ({{ $order->user?->email }})
                        </p>
                    </div>
                    <div>
                        <p class="text-sm text-gray-500">Tổng tiền đơn:</p>
                        <p class="font-semibold text-brand-500">
                            {{ number_format($order->total_price) }} đ
                        </p>
                    </div>
                </div>

                @php
                    $isLocked = $order->status !== 'pending';
                @endphp

                <div class="mt-4">
                    <label for="status" class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">Status</label>
                    <select id="status" name="status" {{ $isLocked ? 'disabled' : '' }}
                        class="h-11 w-full rounded-lg border border-gray-300 bg-transparent px-4 py-2.5 text-sm disabled:cursor-not-allowed disabled:opacity-60 dark:border-gray-700 dark:bg-gray-900 dark:text-white/90">
                        <option value="pending" {{ old('status', $order->status) === 'pending' ? 'selected' : '' }}>Pending</option>
                        <option value="completed" {{ old('status', $order->status) === 'completed' ? 'selected' : '' }}>Completed</option>
                        <option value="cancelled" {{ old('status', $order->status) === 'cancelled' ? 'selected' : '' }}>Cancelled</option>
                    </select>
                    @if ($isLocked)
                        <p class="mt-1.5 text-sm text-gray-500 dark:text-gray-400">
                            Đơn hàng đã ở trạng thái {{ ucfirst($order->status) }}, không thể thay đổi thêm.
                        </p>
                    @endif
                    @error('status')
                        <p class="mt-1.5 text-sm text-red-500">{{ $message }}</p>
                    @enderror
                </div>

                {{-- Danh sách sản phẩm trong đơn --}}
                <div class="mt-6">
                    <div class="mb-3 flex items-center justify-between">
                        <h4 class="text-sm font-medium text-gray-800 dark:text-white/90">Sản phẩm trong đơn</h4>
                        @if (! $isLocked)
                            <span class="text-xs text-gray-500 dark:text-gray-400">Nhập số lượng = 0 để xóa món khỏi đơn</span>
                        @endif
                    </div>

                    <div class="overflow-x-auto rounded-lg border border-gray-200 dark:border-gray-800">
                        <table class="w-full text-left text-sm">
                            <thead class="border-b border-gray-200 bg-gray-50 text-xs uppercase text-gray-500 dark:border-gray-800 dark:bg-white/[0.02]">
                                <tr>
                                    <th class="px-4 py-3">Tên sản phẩm</th>
                                    <th class="px-4 py-3">Đơn giá lúc mua</th>
                                    <th class="px-4 py-3 text-center">Tồn kho</th>
                                    <th class="px-4 py-3 text-center">Số lượng</th>
                                    <th class="px-4 py-3 text-right">Thành tiền</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                                @forelse ($order->products as $product)
                                    <tr>
                                        <td class="px-4 py-3 font-medium text-gray-800 dark:text-white/90">
                                            {{ $product->name }}
                                        </td>
                                        <td class="px-4 py-3 text-gray-600 dark:text-gray-400">
                                            {{ number_format($product->pivot->price) }} đ
                                        </td>
                                        <td class="px-4 py-3 text-center text-gray-500 dark:text-gray-400">
                                            {{ $product->quantity }}
                                        </td>
                                        <td class="px-4 py-3 text-center">
                                            @if ($isLocked)
                                                <span>{{ $product->pivot->quantity }}</span>
                                            @else
                                                <input type="number"
                                                    name="quantities[{{ $product->id }}]"
                                                    min="0"
                                                    value="{{ old('quantities.' . $product->id, $product->pivot->quantity) }}"
                                                    class="h-9 w-20 rounded-lg border border-gray-300 bg-transparent px-2 text-center text-sm text-gray-800 dark:border-gray-700 dark:bg-gray-900 dark:text-white/90" />
                                                @error('quantities.' . $product->id)
                                                    <p class="mt-1 text-xs text-red-500">{{ $message }}</p>
                                                @enderror
                                            @endif
                                        </td>
                                        <td class="px-4 py-3 text-right font-medium text-gray-800 dark:text-white/90">
                                            {{ number_format($product->pivot->price * $product->pivot->quantity) }} đ
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="5" class="px-4 py-4 text-center text-gray-500">
                                            Đơn hàng này chưa có sản phẩm.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="mt-6 flex items-center gap-3">
                    @if (! $isLocked)
                        <button type="submit" class="bg-brand-500 hover:bg-brand-600 flex items-center justify-center gap-2 rounded-lg px-4 py-3 text-sm font-medium text-white">
                            Update
                        </button>
                    @endif

                    <a href="{{ route('orders.index') }}"
                        class="inline-flex items-center justify-center rounded-lg border border-gray-300 bg-white px-5 py-3 text-sm font-medium text-gray-700 shadow-theme-xs transition hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-400 dark:hover:bg-white/[0.03]">
                        {{ $isLocked ? 'Quay lại' : 'Cancel' }}
                    </a>
                </div>
            </form>
        </div>
    </div>
@endsection

