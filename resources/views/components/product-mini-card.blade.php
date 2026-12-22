@props([
    'product',
    'badge' => null,
    'wishlistIds' => null,
    'gallery' => false,
])

@php
    $images = is_array($product->images) ? array_values(array_filter($product->images)) : [];
    $inWishlist = $wishlistIds !== null && in_array($product->id, array_map('intval', (array) $wishlistIds), true);
    $category = $product->relationLoaded('category') ? $product->category : null;
    $soldOut = (int) $product->stock <= 0;
    $requiresVariant = ($product->relationLoaded('variants') ? $product->variants : $product->variants()->get())->isNotEmpty();
    $productUrl = route('products.show', $product->id);
@endphp

<div class="modern-product-card group relative flex flex-col"
     @if ($product->flash_sale_active)
         data-flash-scope
         data-flash-product-id="{{ $product->id }}"
         data-flash-regular-price="{{ number_format($product->regular_price, 0) }} د.ع"
         data-flash-regular-discount="{{ $product->has_regular_discount ? '1' : '0' }}"
         data-flash-regular-percent="{{ $product->has_regular_discount && (float) $product->price > 0 ? (int) round((((float) $product->price - (float) $product->regular_price) / (float) $product->price) * 100) : 0 }}"
     @endif
     @if ($gallery) data-product-gallery @endif>

    <div class="relative">
        <a href="{{ route('products.show', $product->id) }}"
           class="relative block aspect-square overflow-hidden rounded-t-2xl bg-gray-100 dark:bg-gray-800"
           aria-label="{{ $product->name }}">
            @if (count($images) > 0)
                @if ($gallery && count($images) > 1)
                    @foreach ($images as $index => $img)
                        <img src="{{ asset('storage/' . $img) }}"
                             alt="{{ $product->name }}"
                             loading="lazy"
                             data-gallery-image
                             class="absolute inset-0 h-full w-full object-cover transition-opacity duration-500 ease-in-out {{ $index === 0 ? 'z-10 opacity-100' : 'z-0 opacity-0' }}">
                    @endforeach
                @else
                    <img src="{{ asset('storage/' . $images[0]) }}"
                         alt="{{ $product->name }}"
                         loading="lazy"
                         class="h-full w-full object-cover transition duration-700 ease-out group-hover:scale-105">
                @endif
            @else
                <div class="flex h-full w-full items-center justify-center bg-gradient-to-br from-gray-50 to-gray-200 dark:from-gray-800 dark:to-gray-900">
                    <i class="fa-solid fa-image text-4xl text-gray-300 dark:text-gray-600"></i>
                </div>
            @endif

            <div class="pointer-events-none absolute inset-x-0 bottom-0 h-24 bg-gradient-to-t from-black/45 to-transparent opacity-0 transition duration-300 group-hover:opacity-100"></div>
            <span class="pointer-events-none absolute inset-x-3 {{ $product->flash_sale_active && ! $soldOut ? 'bottom-9' : 'bottom-3' }} hidden translate-y-2 items-center justify-center gap-2 rounded-xl bg-white/95 px-3 py-2 text-xs font-extrabold text-gray-900 opacity-0 shadow-lg backdrop-blur transition duration-300 group-hover:translate-y-0 group-hover:opacity-100 sm:flex">
                <i class="fa-solid fa-eye text-sheinPink"></i> عرض التفاصيل
            </span>

            @if ($product->on_sale)
                <span data-flash-badge class="absolute right-2 top-2 z-20 inline-flex items-center rounded-lg bg-sheinPink px-2 py-1 text-[11px] font-extrabold text-white shadow-sm">
                    -{{ $product->discount_percent }}%
                </span>
            @endif

            @if ($badge)
                <span class="absolute right-2 {{ $product->on_sale ? 'top-9' : 'top-2' }} z-20 inline-flex items-center rounded-lg bg-gray-900/85 px-2 py-1 text-[10px] font-extrabold text-white backdrop-blur">
                    {{ $badge }}
                </span>
            @endif

            @if ($soldOut)
                <span class="absolute inset-x-0 bottom-0 z-20 bg-gray-900/80 py-2 text-center text-xs font-extrabold text-white backdrop-blur-sm">
                    نفدت الكمية
                </span>
            @endif

            @if ($product->flash_sale_active && ! $soldOut)
                <div data-flash-only class="absolute inset-x-0 bottom-0 z-20 flex items-center justify-between gap-2 bg-gray-950/80 px-2 py-1 text-[10px] font-bold text-white backdrop-blur-sm">
                    <span class="flex items-center gap-1 text-sheinPink"><i class="fa-solid fa-bolt"></i> عرض محدود</span>
                    <span data-flash-countdown data-flash-product-id="{{ $product->id }}" data-flash-ends-at="{{ $product->flashSaleEndsAtIso() }}">
                        <i class="fa-regular fa-clock"></i> <span data-flash-timer>—</span>
                    </span>
                </div>
            @endif
        </a>

        <form action="{{ route('wishlist.toggle', $product->id) }}" method="POST" class="absolute left-2 top-2 z-30">
            @csrf
            <button type="submit"
                    class="flex h-9 w-9 items-center justify-center rounded-full bg-white/90 shadow-md backdrop-blur transition hover:scale-110 hover:bg-white dark:bg-gray-900/80"
                    title="{{ $inWishlist ? 'إزالة من المفضلة' : 'أضف للمفضلة' }}"
                    aria-label="{{ $inWishlist ? 'إزالة من المفضلة' : 'أضف للمفضلة' }}">
                <i class="{{ $inWishlist ? 'fa-solid fa-heart text-sheinPink' : 'fa-regular fa-heart text-gray-600 dark:text-gray-300' }}"></i>
            </button>
        </form>

        @if ($gallery && count($images) > 1)
            <div class="pointer-events-none absolute inset-0 z-20 flex items-center justify-between px-2 opacity-0 transition-opacity duration-300 group-hover:opacity-100" dir="ltr">
                <button type="button" data-gallery-prev
                        class="pointer-events-auto flex h-8 w-8 items-center justify-center rounded-full border border-white/30 bg-black/25 text-white shadow-lg backdrop-blur transition hover:bg-white hover:text-black"
                        aria-label="الصورة السابقة">
                    <i class="fa-solid fa-chevron-left text-[10px]"></i>
                </button>
                <button type="button" data-gallery-next
                        class="pointer-events-auto flex h-8 w-8 items-center justify-center rounded-full border border-white/30 bg-black/25 text-white shadow-lg backdrop-blur transition hover:bg-white hover:text-black"
                        aria-label="الصورة التالية">
                    <i class="fa-solid fa-chevron-right text-[10px]"></i>
                </button>
            </div>
        @endif
    </div>

    <div class="flex flex-1 flex-col px-2.5 pb-2 pt-1.5">
        @if ($category || $product->rating_count > 0)
            <div class="mb-0.5 flex items-center justify-between gap-1">
                @if ($category)
                    <span class="truncate text-[10px] font-bold leading-4 text-gray-400 dark:text-gray-500">{{ $category->name }}</span>
                @endif
                @if ($product->rating_count > 0)
                    <x-star-rating :rating="$product->average_rating" :count="$product->rating_count" size="text-[9px]" class="shrink-0" />
                @endif
            </div>
        @endif

        <a href="{{ route('products.show', $product->id) }}" class="block">
            <h3 class="product-card-title text-[13px] font-bold leading-5 text-gray-800 transition group-hover:text-sheinPink dark:text-gray-100" title="{{ $product->name }}">
                {{ $product->name }}
            </h3>
        </a>

        <div class="mt-auto pt-1.5">
            <div class="flex flex-wrap items-baseline gap-x-2 gap-y-0.5 whitespace-nowrap">
                @if ($product->on_sale)
                    <span data-flash-current-price class="text-sm font-extrabold text-sheinPink">{{ number_format($product->final_price, 0) }} د.ع</span>
                    <span data-flash-old-price class="text-[10px] font-semibold text-gray-400 line-through">{{ number_format($product->price, 0) }} د.ع</span>
                @else
                    <span data-flash-current-price class="text-sm font-extrabold text-gray-900 dark:text-white">{{ number_format($product->price, 0) }} د.ع</span>
                @endif
            </div>

            <div class="mt-1.5 flex items-center gap-1">
                @if ($soldOut)
                    <button type="button" disabled data-card-add-to-cart
                            class="flex h-8 w-8 shrink-0 cursor-not-allowed items-center justify-center rounded-full border border-gray-200 bg-gray-100 text-gray-400 opacity-60 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-500"
                            title="نفدت الكمية" aria-label="نفدت الكمية">
                        <i class="fa-solid fa-cart-plus text-sm"></i>
                    </button>
                    <button type="button" disabled data-card-buy-now
                            class="flex h-8 flex-1 cursor-not-allowed items-center justify-center gap-1 whitespace-nowrap rounded-full bg-gray-300 px-2 text-[11px] font-extrabold text-gray-500 opacity-60 dark:bg-gray-700 dark:text-gray-400"
                            title="نفدت الكمية" aria-label="نفدت الكمية">
                        <i class="fa-solid fa-bolt text-sm"></i>
                        اشتري الآن
                    </button>
                @elseif ($requiresVariant)
                    <a href="{{ $productUrl }}#product-purchase" data-card-add-to-cart
                       class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full border border-pink-100 bg-pink-50 text-sheinPink transition hover:scale-105 hover:bg-sheinPink hover:text-white dark:border-pink-900/40 dark:bg-pink-900/20"
                       title="إضافة إلى السلة" aria-label="إضافة إلى السلة">
                        <i class="fa-solid fa-cart-plus text-sm"></i>
                    </a>
                    <a href="{{ $productUrl }}#product-purchase" data-card-buy-now
                       class="flex h-8 flex-1 items-center justify-center gap-1 whitespace-nowrap rounded-full bg-amber-400 px-2 text-[11px] font-extrabold text-gray-900 shadow-sm shadow-amber-500/30 transition hover:scale-[1.02] hover:bg-amber-500"
                       title="اشتري الآن" aria-label="اشتري الآن">
                        <i class="fa-solid fa-bolt text-sm"></i>
                        اشتري الآن
                    </a>
                @else
                    <form action="{{ route('cart.add', $product->id) }}" method="POST" class="shrink-0">
                        @csrf
                        <button type="submit" data-card-add-to-cart
                                class="flex h-8 w-8 items-center justify-center rounded-full border border-pink-100 bg-pink-50 text-sheinPink transition hover:scale-105 hover:bg-sheinPink hover:text-white dark:border-pink-900/40 dark:bg-pink-900/20"
                                title="إضافة إلى السلة" aria-label="إضافة إلى السلة">
                            <i class="fa-solid fa-cart-plus text-sm"></i>
                        </button>
                    </form>
                    <form action="{{ route('cart.buy', $product->id) }}" method="POST" class="min-w-0 flex-1">
                        @csrf
                        <button type="submit" data-card-buy-now
                                class="flex h-8 w-full items-center justify-center gap-1 whitespace-nowrap rounded-full bg-amber-400 px-2 text-[11px] font-extrabold text-gray-900 shadow-sm shadow-amber-500/30 transition hover:scale-[1.02] hover:bg-amber-500"
                                title="اشتري الآن" aria-label="اشتري الآن">
                            <i class="fa-solid fa-bolt text-sm"></i>
                            اشتري الآن
                        </button>
                    </form>
                @endif
            </div>
        </div>
    </div>
</div>
