@props([
    'align' => 'right',
    'width' => '48',
    'contentClasses' => 'py-1 bg-white dark:bg-gray-700',
])

@php
$alignmentClasses = $align === 'left'
    ? 'ltr:left-0 rtl:right-0'
    : 'ltr:right-0 rtl:left-0';

$width = $width === '48' ? 'w-48' : $width;
@endphp

<div class="relative" data-native-dropdown>
    <div data-native-dropdown-trigger>
        {{ $trigger }}
    </div>

    <div data-native-dropdown-panel hidden
         class="absolute z-50 mt-2 {{ $width }} rounded-md shadow-lg {{ $alignmentClasses }}">
        <div class="rounded-md ring-1 ring-black ring-opacity-5 {{ $contentClasses }}">
            {{ $content }}
        </div>
    </div>
</div>
