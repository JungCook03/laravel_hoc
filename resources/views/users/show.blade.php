@extends('layouts.app')

@section('content')
    <x-common.page-breadcrumb pageTitle="User Profile: {{ $user->name }}" />

    <div class="space-y-6">
        <div class="rounded-xl border border-gray-200 bg-white p-6 dark:border-gray-800 dark:bg-white/[0.03]">
            <div class="mb-6 flex flex-wrap items-center justify-between gap-4 border-b border-gray-200 pb-4 dark:border-gray-800">
                <div class="flex items-center gap-4">
                    @if ($user->profile?->avatar_url)
                        <img src="{{ $user->profile->avatar_url }}" alt="{{ $user->name }}"
                            class="h-16 w-16 rounded-full object-cover border border-gray-200 dark:border-gray-700" />
                    @else
                        <div class="flex h-16 w-16 items-center justify-center rounded-full bg-brand-500/10 text-xl font-bold text-brand-500">
                            {{ strtoupper(substr($user->name, 0, 1)) }}
                        </div>
                    @endif
                    <div>
                        <h3 class="text-lg font-semibold text-gray-800 dark:text-white/90">{{ $user->name }}</h3>
                        <p class="text-sm text-gray-500 dark:text-gray-400">{{ $user->email }}</p>
                    </div>
                </div>

                <div class="flex items-center gap-2">
                    <a href="{{ route('users.edit', $user) }}"
                        class="bg-brand-500 hover:bg-brand-600 inline-flex items-center justify-center rounded-lg px-4 py-2 text-sm font-medium text-white transition">
                        Cập nhật Profile
                    </a>
                </div>
            </div>

            <div class="grid grid-cols-1 gap-6 md:grid-cols-2">
                <div class="space-y-3 text-sm">
                    <h4 class="font-semibold text-gray-800 dark:text-white/90">Thông tin tài khoản</h4>
                    <p><span class="text-gray-500">Tên tài khoản:</span> <span class="font-medium text-gray-800 dark:text-white/90">{{ $user->name }}</span></p>
                    <p><span class="text-gray-500">Email:</span> <span class="font-medium text-gray-800 dark:text-white/90">{{ $user->email }}</span></p>
                    <p><span class="text-gray-500">Vai trò (Role):</span> <span class="font-medium uppercase text-gray-800 dark:text-white/90">{{ $user->role ?? 'user' }}</span></p>
                    <p><span class="text-gray-500">Trạng thái:</span>
                        @if ($user->is_active ?? true)
                            <span class="inline-flex items-center rounded-full bg-green-100 px-2.5 py-0.5 text-xs font-medium text-green-800 dark:bg-green-900/30 dark:text-green-300">Active</span>
                        @else
                            <span class="inline-flex items-center rounded-full bg-red-100 px-2.5 py-0.5 text-xs font-medium text-red-800 dark:bg-red-900/30 dark:text-red-300">Inactive</span>
                        @endif
                    </p>
                    <p><span class="text-gray-500">Tổng số đơn hàng:</span> <span class="font-medium text-gray-800 dark:text-white/90">{{ $user->orders_count }}</span></p>
                </div>

                <div class="space-y-3 text-sm">
                    <h4 class="font-semibold text-gray-800 dark:text-white/90">Thông tin cá nhân (Profile)</h4>
                    <p><span class="text-gray-500">Họ và tên:</span> <span class="font-medium text-gray-800 dark:text-white/90">{{ $user->profile?->full_name ?? 'Chưa cập nhật' }}</span></p>
                    <p><span class="text-gray-500">Số điện thoại:</span> <span class="font-medium text-gray-800 dark:text-white/90">{{ $user->profile?->phone ?? 'Chưa cập nhật' }}</span></p>
                    <p><span class="text-gray-500">Giới tính:</span> <span class="font-medium text-gray-800 dark:text-white/90">{{ $user->profile?->gender ?? 'Chưa cập nhật' }}</span></p>
                    <p><span class="text-gray-500">Ngày sinh:</span> <span class="font-medium text-gray-800 dark:text-white/90">{{ $user->profile?->birthday ?? 'Chưa cập nhật' }}</span></p>
                    <p><span class="text-gray-500">Địa chỉ:</span> <span class="font-medium text-gray-800 dark:text-white/90">{{ $user->profile?->address ?? 'Chưa cập nhật' }}</span></p>
                </div>
            </div>
        </div>

        <div>
            <a href="{{ route('users.index') }}"
                class="inline-flex items-center rounded-lg border border-gray-300 bg-white px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300">
                ← Quay lại danh sách Users
            </a>
        </div>
    </div>
@endsection
