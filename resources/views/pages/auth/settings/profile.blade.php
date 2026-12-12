@extends('layouts.app')

@section('content')
    <x-common.page-breadcrumb pageTitle="Profile">
        <x-slot:breadcrumbs>
            <li>
                <a href="{{ route('dashboard') }}" class="text-gray-700 hover:text-brand-600 dark:text-gray-400 dark:hover:text-brand-500">Dashboard</a>
            </li>
            <li>
                <span class="text-gray-700 dark:text-gray-400">Profile</span>
            </li>
        </x-slot:breadcrumbs>
    </x-common.page-breadcrumb>

    <x-layouts.settings title="Profile" description="Update your name and email address">
        @if (session('status'))
            <div class="mb-6">
                <x-ui.alert variant="success" :message="session('status')" />
            </div>
        @endif

        @if ($errors->any())
            <div class="mb-6">
                <x-alert type="danger" :message="$errors->all()" />
            </div>
        @endif

        <form method="POST" action="{{ route('settings.profile.update') }}" enctype="multipart/form-data" class="space-y-6">
            @csrf
            @method('PUT')

            <!-- Avatar Section: Hiện thẳng ảnh tròn và bên phải có button "Thay đổi" -->
            <div x-data="{
                photoPreview: '{{ $user->avatarUrl() }}',
                updatePhotoPreview() {
                    const file = this.$refs.photo.files[0];
                    if (!file) return;
                    const reader = new FileReader();
                    reader.onload = (e) => {
                        this.photoPreview = e.target.result;
                    };
                    reader.readAsDataURL(file);
                }
            }" class="flex items-center gap-6 pb-6 border-b border-gray-200 dark:border-gray-800">
                <!-- Vòng tròn Avatar hiện thẳng ảnh, tự động cắt tròn chuẩn -->
                <div class="relative shrink-0">
                    <div class="rounded-full overflow-hidden ring-2 ring-gray-200 dark:ring-gray-700 shadow-sm bg-gray-100 dark:bg-gray-800"
                         style="width: 96px; height: 96px; min-width: 96px; min-height: 96px; max-width: 96px; max-height: 96px; border-radius: 50%;">
                        <img :src="photoPreview" alt="Avatar" class="block"
                             style="width: 100%; height: 100%; object-fit: cover; object-position: center; border-radius: 50%; display: block;" />
                    </div>
                </div>

                <!-- Bên phải là Button "Thay đổi" -->
                <div class="flex flex-col items-start gap-2">
                    <input
                        type="file"
                        name="avatar"
                        id="avatar"
                        class="hidden"
                        x-ref="photo"
                        accept="image/*"
                        x-on:change="updatePhotoPreview()"
                    />

                    <div class="flex items-center gap-3">
                        <button
                            type="button"
                            x-on:click.prevent="$refs.photo.click()"
                            class="px-4 py-2 text-sm font-medium text-gray-700 bg-white border border-gray-300 rounded-lg hover:bg-gray-50 dark:bg-gray-800 dark:text-gray-200 dark:border-gray-700 dark:hover:bg-gray-700 shadow-theme-xs transition-colors cursor-pointer"
                        >
                            Thay đổi
                        </button>

                        <button
                            type="button"
                            x-show="photoPreview !== '{{ $user->avatarUrl() }}'"
                            style="display: none;"
                            x-on:click.prevent="photoPreview = '{{ $user->avatarUrl() }}'; $refs.photo.value = ''"
                            class="px-3 py-2 text-sm font-medium text-red-600 hover:text-red-700 dark:text-red-400 transition-colors cursor-pointer"
                        >
                            Hủy
                        </button>
                    </div>

                    @error('avatar')
                        <p class="text-xs text-red-600 dark:text-red-400">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            <!-- Bố cục Form sắp xếp ngay ngắn (Grid 2 cột) -->
            <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                <!-- Tên đăng nhập -->
                <div>
                    <x-forms.input
                        name="name"
                        label="Tên tài khoản (Username)"
                        type="text"
                        :value="$user->name"
                        required
                        autofocus
                    />
                </div>

                <!-- Email -->
                <div>
                    <x-forms.input
                        name="email"
                        label="Địa chỉ Email"
                        type="email"
                        :value="$user->email"
                        required
                    />
                </div>

                <!-- Họ và tên -->
                <div>
                    <x-forms.input
                        name="full_name"
                        label="Họ và tên"
                        type="text"
                        :value="old('full_name', $user->profile?->full_name)"
                    />
                </div>

                <!-- Số điện thoại -->
                <div>
                    <x-forms.input
                        name="phone"
                        label="Số điện thoại"
                        type="text"
                        :value="old('phone', $user->profile?->phone)"
                    />
                </div>

                <!-- Giới tính -->
                <div>
                    <label for="gender" class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">
                        Giới tính
                    </label>
                    <select
                        id="gender"
                        name="gender"
                        class="dark:bg-dark-900 shadow-theme-xs focus:border-brand-300 focus:ring-brand-500/10 dark:focus:border-brand-800 h-11 w-full rounded-lg border border-gray-300 bg-transparent px-4 py-2.5 text-sm text-gray-800 focus:ring-3 focus:outline-hidden dark:border-gray-700 dark:bg-gray-900 dark:text-white/90"
                    >
                        <option value="">-- Chọn giới tính --</option>
                        <option value="Nam" {{ old('gender', $user->profile?->gender) === 'Nam' ? 'selected' : '' }}>Nam</option>
                        <option value="Nữ" {{ old('gender', $user->profile?->gender) === 'Nữ' ? 'selected' : '' }}>Nữ</option>
                    </select>
                    @error('gender')
                        <p class="mt-1.5 text-sm text-red-600 dark:text-red-400">{{ $message }}</p>
                    @enderror
                </div>

                <!-- Ngày sinh -->
                <div>
                    <x-forms.input
                        name="birthday"
                        label="Ngày sinh"
                        type="date"
                        :value="old('birthday', $user->profile?->birthday)" 
                    />
                </div>

                <!-- Địa chỉ (Trải rộng 2 cột) -->
                <div class="md:col-span-2">
                    <x-forms.input
                        name="address"
                        label="Địa chỉ"
                        type="text"
                        :value="old('address', $user->profile?->address)"
                    />
                </div>
            </div>

            <!-- Nút Lưu thay đổi -->
            <div class="flex items-center justify-end gap-3 pt-4 border-t border-gray-200 dark:border-gray-800">
                <x-ui.button type="submit" variant="primary">
                    Lưu thay đổi
                </x-ui.button>
            </div>
        </form>

        <!-- Delete Account Section -->
        <div class="mt-8 border-t border-gray-200 pt-8 dark:border-gray-700">
            <h3 class="text-lg font-semibold text-gray-900 dark:text-white">Delete account</h3>
            <p class="mt-1 text-sm text-gray-600 dark:text-gray-400">Delete your account and all of its resources</p>

            <form method="POST" action="{{ route('settings.profile.destroy') }}" class="mt-4"
                  onsubmit="return confirm('Are you sure you want to delete your account? This action cannot be undone.');">
                @csrf
                @method('DELETE')
                <x-ui.button
                    type="submit"
                    variant="primary"
                    className="bg-red-600 hover:bg-red-700 dark:bg-red-700 dark:hover:bg-red-800"
                >
                    Delete account
                </x-ui.button>
            </form>
        </div>
    </x-layouts.settings>
@endsection
