@props([
    'type' => 'danger',
    'message' => null,
    'messages' => null,
])

@php
    // Chuẩn hóa về một danh sách (mảng) duy nhất
    $list = [];

    if (!empty($messages)) {
        $list = is_iterable($messages) ? $messages : [$messages];
    } elseif (!empty($message)) {
        $list = is_iterable($message) ? $message : [$message];
    }

    // Mapping màu sắc Tailwind phù hợp với theme dự án (vẫn giữ class Bootstrap alert alert-*)
    $tailwindClasses = match($type) {
        'danger', 'error' => 'bg-red-50 text-red-800 border-red-200 dark:bg-gray-800 dark:text-red-400 dark:border-red-800',
        'success'         => 'bg-green-50 text-green-800 border-green-200 dark:bg-gray-800 dark:text-green-400 dark:border-green-800',
        'warning'         => 'bg-yellow-50 text-yellow-800 border-yellow-200 dark:bg-gray-800 dark:text-yellow-400 dark:border-yellow-800',
        default           => 'bg-blue-50 text-blue-800 border-blue-200 dark:bg-gray-800 dark:text-blue-400 dark:border-blue-800',
    };
@endphp

@if (!empty($list) || !$slot->isEmpty())
    <div {{ $attributes->merge(['class' => "alert alert-{$type} relative flex items-start justify-between p-4 mb-4 text-sm rounded-lg border {$tailwindClasses}"]) }} role="alert">
        <div class="flex-1">
            @if (count($list) > 1)
                {{-- Trường hợp danh sách nhiều thông báo --}}
                <ul class="list-disc list-inside space-y-1">
                    @foreach ($list as $msg)
                        <li>{{ $msg }}</li>
                    @endforeach
                </ul>
            @elseif (count($list) === 1)
                {{-- Trường hợp chỉ có 1 thông báo đơn --}}
                <span>{{ is_array($list) ? reset($list) : $list->first() }}</span>
            @else
                {{ $slot }}
            @endif
        </div>

        {{-- Nút đóng thông báo --}}
        <button type="button"
                class="btn-close ml-3 -mr-1.5 -my-1.5 rounded-lg p-1.5 inline-flex items-center justify-center text-gray-500 hover:text-gray-900 focus:outline-hidden dark:text-gray-400 dark:hover:text-white"
                data-bs-dismiss="alert"
                aria-label="Close"
                onclick="this.closest('.alert').remove()">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
            </svg>
        </button>
    </div>
@endif
