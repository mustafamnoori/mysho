@props(['rating' => 0, 'count' => null, 'size' => 'text-xs'])

@php
    $rounded = (int) round((float) $rating);
@endphp

<div {{ $attributes->merge(['class' => 'flex items-center gap-1']) }}
     title="التقييم {{ number_format((float) $rating, 1) }} من 5">
    <span class="flex text-yellow-400 {{ $size }}">
        @for ($i = 1; $i <= 5; $i++)
            <i class="fa-{{ $i <= $rounded ? 'solid' : 'regular' }} fa-star {{ $i <= $rounded ? '' : 'text-gray-300 dark:text-gray-600' }}"></i>
        @endfor
    </span>

    @if ($count !== null)
        <span class="text-[11px] text-gray-500 dark:text-gray-400">({{ $count }})</span>
    @endif
</div>
