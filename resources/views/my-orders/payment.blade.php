@extends('layouts.app')

@section('content')
    <x-common.page-breadcrumb pageTitle="Thanh toán chuyển khoản SePay #{{ $order->id }}" />

    <div class="mx-auto max-w-4xl space-y-6"
        x-data="{
            secondsLeft: 900,
            paid: false,
            copiedField: '',
            init() {
                setInterval(() => {
                    if (this.secondsLeft > 0) this.secondsLeft--;
                }, 1000);

                // Tự động kiểm tra Webhook SePay mỗi 3 giây
                const poller = setInterval(async () => {
                    if (this.paid) {
                        clearInterval(poller);
                        return;
                    }
                    try {
                        const res = await fetch('{{ route('my-orders.payment-status', $order) }}', {
                            headers: { 'Accept': 'application/json' }
                        });
                        const data = await res.json();
                        if (data.payment_status === 'paid') {
                            this.paid = true;
                            clearInterval(poller);
                            setTimeout(() => {
                                window.location.href = '{{ route('my-orders.show', $order) }}';
                            }, 1200);
                        }
                    } catch (e) {}
                }, 3000);
            },
            formatTime() {
                const m = String(Math.floor(this.secondsLeft / 60)).padStart(2, '0');
                const s = String(this.secondsLeft % 60).padStart(2, '0');
                return m + ':' + s;
            },
            copyText(text, field) {
                navigator.clipboard.writeText(text);
                this.copiedField = field;
                setTimeout(() => this.copiedField = '', 1500);
            }
        }">

        {{-- Thông báo khi Webhook nhận tiền thành công --}}
        <div x-show="paid" style="display: none;"
            class="rounded-xl border border-green-200 bg-green-50 p-4 text-sm font-medium text-green-800 dark:border-green-800 dark:bg-green-900/30 dark:text-green-300">
            Thanh toán SePay thành công! Đang chuyển về chi tiết đơn hàng...
        </div>

        <div class="grid grid-cols-1 gap-6 md:grid-cols-2">
            {{-- Cột trái: Mã QR VietQR từ SePay --}}
            <div class="flex flex-col items-center justify-center rounded-xl border border-gray-200 bg-white p-6 text-center dark:border-gray-800 dark:bg-white/[0.03]">
                <span class="mb-2 inline-flex items-center gap-1.5 rounded-full bg-blue-50 px-3 py-1 text-xs font-semibold text-blue-700 dark:bg-blue-900/30 dark:text-blue-300">
                    SePay VietQR • Test Mode
                </span>
                <h3 class="text-base font-semibold text-gray-800 dark:text-white/90">
                    Quét mã QR bằng App Ngân hàng
                </h3>
                <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">
                    Hết hạn sau: <strong class="text-red-500" x-text="formatTime()">15:00</strong>
                </p>

                <div class="my-5 rounded-2xl border border-gray-200 bg-white p-3 shadow-sm">
                    <img src="{{ $qrUrl }}" alt="QR Thanh toán SePay đơn #{{ $order->id }}" class="h-60 w-60 object-contain" />
                </div>

                <div class="flex items-center gap-2 text-xs text-gray-500 dark:text-gray-400">
                    <span class="h-2.5 w-2.5 animate-pulse rounded-full bg-green-500"></span>
                    <span>Đang tự động chờ xác nhận từ SePay Webhook...</span>
                </div>
            </div>

            {{-- Cột phải: Chi tiết chuyển khoản & Test Mode --}}
            <div class="flex flex-col justify-between rounded-xl border border-gray-200 bg-white p-6 dark:border-gray-800 dark:bg-white/[0.03]">
                <div class="space-y-4">
                    <div class="border-b border-gray-200 pb-3 dark:border-gray-800">
                        <h3 class="text-base font-semibold text-gray-800 dark:text-white/90">
                            Thông tin chuyển khoản thủ công
                        </h3>
                        <p class="text-xs text-gray-500 dark:text-gray-400">
                            Đơn hàng #{{ $order->id }} — Khách hàng: {{ $order->user?->name }}
                        </p>
                    </div>

                    <div class="space-y-3 text-sm">
                        <div class="flex items-center justify-between">
                            <span class="text-gray-500">Ngân hàng:</span>
                            <strong class="text-gray-800 dark:text-white/90">{{ $bankCode }}</strong>
                        </div>

                        <div class="flex items-center justify-between">
                            <span class="text-gray-500">Số tài khoản:</span>
                            <div class="flex items-center gap-2">
                                <strong class="text-gray-800 dark:text-white/90">{{ $accountNumber }}</strong>
                                <button type="button" @click="copyText('{{ $accountNumber }}', 'acc')"
                                    class="rounded border border-gray-300 px-2 py-0.5 text-xs text-gray-600 hover:bg-gray-100 dark:border-gray-700 dark:text-gray-300">
                                    <span x-text="copiedField === 'acc' ? 'Đã chép' : 'Copy'"></span>
                                </button>
                            </div>
                        </div>

                        <div class="flex items-center justify-between">
                            <span class="text-gray-500">Chủ tài khoản:</span>
                            <strong class="text-gray-800 dark:text-white/90">{{ $accountName }}</strong>
                        </div>

                        <div class="flex items-center justify-between">
                            <span class="text-gray-500">Số tiền:</span>
                            <strong class="text-lg text-brand-500">{{ number_format($amount) }} đ</strong>
                        </div>

                        <div class="flex items-center justify-between rounded-lg bg-yellow-50 p-3 dark:bg-yellow-900/20">
                            <span class="text-yellow-800 dark:text-yellow-300">Nội dung CK:</span>
                            <div class="flex items-center gap-2">
                                <strong class="font-mono text-base text-yellow-900 dark:text-yellow-200">{{ $transferContent }}</strong>
                                <button type="button" @click="copyText('{{ $transferContent }}', 'des')"
                                    class="rounded border border-yellow-300 bg-white px-2 py-0.5 text-xs text-yellow-800 hover:bg-yellow-100">
                                    <span x-text="copiedField === 'des' ? 'Đã chép' : 'Copy'"></span>
                                </button>
                            </div>
                        </div>
                    </div>

                    {{-- Hướng dẫn test SePay Test Mode --}}
                    <div class="rounded-lg border border-dashed border-gray-300 bg-gray-50 p-3 text-xs text-gray-600 dark:border-gray-700 dark:bg-gray-800/60 dark:text-gray-300">
                        <p class="font-semibold text-gray-800 dark:text-white">Test với SePay Sandbox (my.sepay.vn):</p>
                        <p class="mt-1">
                            Webhook URL: <code class="rounded bg-gray-200 px-1 py-0.5 dark:bg-gray-700">/api/sepay/webhook</code>
                            — nhập đúng số tiền <strong>{{ $amount }}</strong> và nội dung <strong>{{ $transferContent }}</strong> ở mục <em>Mô phỏng giao dịch</em>.
                        </p>
                    </div>
                </div>

                <div class="mt-6 space-y-2.5">
                    {{-- Nút giả lập nhanh khi demo local không dùng ngrok --}}
                    <form action="{{ route('my-orders.simulate-sepay', $order) }}" method="POST">
                        @csrf
                        <button type="submit"
                            class="bg-brand-500 hover:bg-brand-600 w-full rounded-lg px-4 py-3 text-sm font-medium text-white transition">
                            Mô phỏng nhận tiền SePay (Test Mode cục bộ)
                        </button>
                    </form>

                    <form action="{{ route('my-orders.payment-return', $order) }}" method="POST">
                        @csrf
                        <input type="hidden" name="result" value="cancel" />
                        <button type="submit"
                            class="w-full rounded-lg border border-gray-300 bg-white px-4 py-2.5 text-sm font-medium text-gray-700 transition hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300">
                            Để sau / Quay lại đơn hàng
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection
