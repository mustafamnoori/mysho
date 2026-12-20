@props(['product', 'badge' => null])

<div class="modern-product-card group flex flex-col"
     @if ($product->flash_sale_active)
         data-flash-scope
         data-flash-product-id="{{ $product->id }}"
         data-flash-regular-price="{{ number_format($product->regular_price, 0) }} د.ع"
         data-flash-regular-discount="{{ $product->has_regular_discount ? '1' : '0' }}"
         data-flash-regular-percent="{{ $product->has_regular_discount && (float) $product->price > 0 ? (int) round((((float) $product->price - (float) $product->regular_price) / (float) $product->price) * 100) : 0 }}"
     @endif>
    <a href="{{ route('products.show', $product->id) }}"
       class="relative block aspect-[3/4] overflow-hidden rounded-t-2xl bg-gray-100 dark:bg-gray-800">
        @if ($product->images && count($product->images) > 0)
            <img src="{{ asset('storage/' . $product->images[0]) }}"
                 alt="{{ $product->name }}"
                 loading="lazy"
                 class="h-full w-full object-cover transition duration-500 group-hover:scale-105">
        @else
            <div class="flex h-full w-full items-center justify-center">
                <i class="fa-solid fa-image text-4xl text-gray-300"></i>
            </div>
        @endif

        @if ($badge)
            <span class="absolute right-2 top-2 z-20 rounded-sm bg-gray-900/85 px-2 py-1 text-[10px] font-bold text-white">
                {{ $badge }}
            </span>
        @endif

        @if ($product->on_sale)
            <span data-flash-badge class="absolute left-2 top-2 z-20 rounded-sm bg-sheinPink px-2 py-1 text-[10px] font-bold text-white">
                -{{ $product->discount_percent }}%
            </span>
        @endif
    </a>

    <div class="mt-auto p-3">
        <a href="{{ route('products.show', $product->id) }}">
            <h3 class="truncate text-sm text-gray-800 transition group-hover:text-sheinPink dark:text-gray-200">
                {{ $product->name }}
            </h3>
        </a>

        <x-star-rating :rating="$product->average_rating" :count="$product->rating_count" class="mt-1" />

        @if ($product->flash_sale_active)
            <div data-flash-only class="mt-2 flex items-center justify-between gap-2 rounded-lg bg-sheinPink/10 px-2 py-1 text-[11px] font-bold text-sheinPink dark:bg-sheinPink/15">
                <span class="flex items-center gap-1"><i class="fa-solid fa-bolt"></i> عرض محدود</span>
                <span data-flash-countdown data-flash-product-id="{{ $product->id }}" data-flash-ends-at="{{ $product->flashSaleEndsAtIso() }}">
                    <i class="fa-regular fa-clock"></i> <span data-flash-timer>—</span>
                </span>
            </div>
        @endif

        <div class="mt-1 flex items-center gap-2">
            @if ($product->on_sale)
                <span data-flash-current-price class="text-sm font-bold text-sheinPink">{{ number_format($product->final_price, 0) }} د.ع</span>
                <span data-flash-old-price class="text-xs text-gray-400 line-through">{{ number_format($product->price, 0) }} د.ع</span>
            @else
                <span data-flash-current-price class="text-sm font-bold text-gray-900 dark:text-white">{{ number_format($product->price, 0) }} د.ع</span>
            @endif
        </div>
    </div>
</div>
