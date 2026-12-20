@props([
    'name',
    'show' => false,
    'maxWidth' => '2xl',
])

@php
$maxWidthClass = match ($maxWidth) {
    'sm' => 'sm:max-w-sm',
    'md' => 'sm:max-w-md',
    'lg' => 'sm:max-w-lg',
    'xl' => 'sm:max-w-xl',
    default => 'sm:max-w-2xl',
};
@endphp

<div id="{{ $name }}" data-native-modal {{ $show ? '' : 'hidden' }}
     class="fixed inset-0 z-50 overflow-y-auto px-4 py-6 sm:px-0">
    <div data-native-modal-backdrop data-modal-close class="fixed inset-0 bg-gray-500 opacity-75 dark:bg-gray-900"></div>
    <div class="relative mx-auto mt-16 w-full {{ $maxWidthClass }} overflow-hidden rounded-lg bg-white shadow-xl dark:bg-gray-800">
        {{ $slot }}
    </div>
</div>
