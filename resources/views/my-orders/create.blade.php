@extends('layouts.app')

@section('content')
    <x-common.page-breadcrumb pageTitle="New Order" />

    <div class="space-y-6">
        <div class="rounded-xl border border-gray-200 bg-white dark:border-gray-800 dark:bg-white/[0.03]">
            <div class="border-b border-gray-200 px-6 py-4 dark:border-gray-800">
                <h3 class="text-base font-medium text-gray-800 dark:text-white/90">
                    Đặt đơn hàng mới
                </h3>
            </div>

            <form action="{{ route('my-orders.store') }}" method="POST" class="p-6 space-y-4">
                @csrf

                <div>
                    <label for="product_id" class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">
                        Chọn sản phẩm
                    </label>
                    <select id="product_id" name="product_id" required
                        class="h-11 w-full rounded-lg border border-gray-300 bg-transparent px-4 py-2.5 text-sm text-gray-800 dark:border-gray-700 dark:bg-gray-900 dark:text-white/90">
                        <option value="">-- Chọn sản phẩm --</option>
                        @foreach ($products as $product)
                            <option value="{{ $product->id }}" {{ (string) old('product_id') === (string) $product->id ? 'selected' : '' }}>
                                {{ $product->name }} — {{ number_format($product->price) }} đ (Còn: {{ $product->quantity }})
                            </option>
                        @endforeach
                    </select>
                    @error('product_id')
                        <p class="mt-1.5 text-sm text-red-500">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <x-forms.input label="Số lượng" name="quantity" type="number" min="1" :value="old('quantity', 1)" required />
                    @error('quantity')
                        <p class="mt-1.5 text-sm text-red-500">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label class="mb-2 block text-sm font-medium text-gray-700 dark:text-gray-400">
                        Phương thức thanh toán
                    </label>
                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                        <label class="flex cursor-pointer items-start gap-3 rounded-xl border border-gray-200 p-4 transition hover:border-brand-500 dark:border-gray-700">
                            <input type="radio" name="payment_method" value="cod"
                                {{ old('payment_method', 'cod') === 'cod' ? 'checked' : '' }}
                                class="mt-1 text-brand-500 focus:ring-brand-500" />
                            <div>
                                <p class="text-sm font-semibold text-gray-800 dark:text-white/90">Thanh toán khi nhận hàng (COD)</p>
                                <p class="text-xs text-gray-500 dark:text-gray-400">Trả tiền mặt khi shipper giao hàng thành công.</p>
                            </div>
                        </label>

                        <label class="flex cursor-pointer items-start gap-3 rounded-xl border border-gray-200 p-4 transition hover:border-brand-500 dark:border-gray-700">
                            <input type="radio" name="payment_method" value="sepay"
                                {{ old('payment_method') === 'sepay' ? 'checked' : '' }}
                                class="mt-1 text-brand-500 focus:ring-brand-500" />
                            <div>
                                <p class="text-sm font-semibold text-brand-500">Chuyển khoản QR Ngân hàng (SePay)</p>
                                <p class="text-xs text-gray-500 dark:text-gray-400">Quét mã VietQR động, tự động xác nhận qua Webhook SePay.</p>
                            </div>
                        </label>
                    </div>
                    @error('payment_method')
                        <p class="mt-1.5 text-sm text-red-500">{{ $message }}</p>
                    @enderror
                </div>

                <div class="pt-2 flex items-center gap-3">
                    <button type="submit"
                        class="bg-brand-500 hover:bg-brand-600 flex items-center justify-center gap-2 rounded-lg px-4 py-3 text-sm font-medium text-white">
                        Đặt hàng
                    </button>

                    <a href="{{ route('my-orders.index') }}"
                        class="inline-flex items-center justify-center rounded-lg border border-gray-300 bg-white px-5 py-3 text-sm font-medium text-gray-700 shadow-theme-xs transition hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-400 dark:hover:bg-white/[0.03]">
                        Cancel
                    </a>
                </div>
            </form>
        </div>
    </div>
@endsection
