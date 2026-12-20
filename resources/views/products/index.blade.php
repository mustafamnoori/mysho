@extends('layouts.store')

@section('title', 'المنتجات | متجري')

@section('content')
    <!-- إصلاح أداء المفضلة -->
    @php
        $userWishlist = auth()->check() ? auth()->user()->wishlist->pluck('product_id')->toArray() : [];
    @endphp

    <!-- 1. اللافتات الإعلانية -->
    <div class="relative w-full h-[42vh] md:h-[58vh] bg-gray-200 dark:bg-gray-800 overflow-hidden">
        <div class="swiper mySwiper h-full">
            <div class="swiper-wrapper">
                <div class="swiper-slide relative">
                    <img src="https://images.unsplash.com/photo-1483985988355-763728e1935b?q=80&w=2070&auto=format&fit=crop" class="w-full h-full object-cover" alt="Sale Banner">
                    <div class="absolute inset-0 bg-gradient-to-t from-black/70 via-black/20 to-transparent flex items-end md:items-center">
                        <div class="container mx-auto px-6 pb-10 md:p-4 text-white">
                            <span class="mb-3 inline-flex rounded-full border border-white/30 bg-white/10 px-4 py-1.5 text-xs font-bold backdrop-blur-md">تشكيلة الموسم</span>
                            <h2 class="max-w-xl text-4xl md:text-6xl font-extrabold leading-tight mb-5">تخفيضات تصل إلى 70%</h2>
                            <a href="#products-grid" class="inline-flex items-center gap-2 rounded-full bg-sheinPink px-7 py-3.5 font-bold shadow-lg shadow-red-500/20 transition hover:-translate-y-0.5 hover:bg-red-600">تسوق الآن <i class="fa-solid fa-arrow-left-long"></i></a>
                        </div>
                    </div>
                </div>
                <div class="swiper-slide relative">
                    <img src="https://images.unsplash.com/photo-1445205170230-053b83016050?q=80&w=2070&auto=format&fit=crop" class="w-full h-full object-cover" alt="New Arrivals Banner">
                    <div class="absolute inset-0 bg-black/40 flex items-center justify-center">
                        <div class="text-center text-white p-4">
                            <h2 class="text-3xl md:text-5xl font-extrabold mb-4">وصل حديثاً</h2>
                            <a href="#products-grid" class="bg-white text-black px-8 py-3 rounded-full font-bold hover:bg-gray-200 transition">اكتشف المزيد</a>
                        </div>
                    </div>
                </div>
            </div>
            <div class="swiper-button-next text-white"></div>
            <div class="swiper-button-prev text-white"></div>
            <div class="swiper-pagination"></div>
        </div>
    </div>

    <!-- 2. شريط الأقسام -->
    <div class="bg-white/95 dark:bg-sheinDark/95 py-8 border-b border-gray-100/80 dark:border-gray-800">
        <div class="container mx-auto px-4">
            <h2 class="text-xl font-bold text-center mb-6 text-gray-800 dark:text-white">تسوق حسب الفئة</h2>
            <div class="flex justify-center gap-6 md:gap-10 overflow-x-auto pb-4 scrollbar-hide">
                <!-- إزالة الكاش لتفادي الأخطاء -->
                @foreach(\App\Models\Category::with('children')->whereNull('parent_id')->take(6)->get() as $cat)
                    <a href="{{ route('products.index', ['category' => $cat->id]) }}#products-grid" class="flex flex-col items-center gap-3 group min-w-[96px]">
                        <div class="w-20 h-20 md:w-24 md:h-24 rounded-2xl bg-gray-100 dark:bg-gray-800 flex items-center justify-center overflow-hidden border border-gray-100 dark:border-white/10 shadow-sm transition-all duration-300 group-hover:-translate-y-1 group-hover:border-sheinPink group-hover:shadow-xl group-hover:shadow-red-500/10">
                            @if($cat->image)
                                <img src="{{ asset('storage/' . $cat->image) }}" alt="{{ $cat->name }}" class="w-full h-full object-cover">
                            @else
                                <i class="fa-solid fa-tshirt text-3xl text-gray-400 group-hover:text-sheinPink transition"></i>
                            @endif
                        </div>
                        <span class="text-sm font-semibold text-gray-700 dark:text-gray-300 group-hover:text-sheinPink transition">{{ $cat->name }}</span>
                    </a>
                @endforeach
            </div>
        </div>
    </div>

    <!-- 3. شبكة المنتجات -->
    <div id="products-grid" class="container mx-auto px-4 py-8">
        <h2 class="text-2xl font-bold mb-6 text-gray-800 dark:text-white">
            @if(request('search'))
                نتائج البحث عن «{{ request('search') }}»
            @elseif(isset($currentCategory) && $currentCategory)
                {{ $currentCategory->name }}
            @else
                المنتجات الرائجة
            @endif
        </h2>

        @if(isset($currentCategory) && $currentCategory)
            @php
                $subcategories = $currentCategory->parent_id
                    ? $currentCategory->parent?->children ?? collect()
                    : $currentCategory->children;
            @endphp

            @if($subcategories->isNotEmpty())
                <div class="mb-8">
                    <p class="mb-3 text-sm font-bold text-gray-600 dark:text-gray-300">
                        {{ $currentCategory->parent_id ? 'أقسام مشابهة' : 'الأقسام الفرعية' }}
                    </p>
                    <div class="flex gap-4 overflow-x-auto pb-3">
                        @foreach($subcategories as $subcategory)
                            <a href="{{ route('products.index', ['category' => $subcategory->id]) }}#products-grid"
                               class="min-w-[110px] text-center group">
                                <div class="mx-auto h-20 w-20 overflow-hidden rounded-full border-2 {{ (int) request('category') === $subcategory->id ? 'border-sheinPink' : 'border-transparent' }} bg-gray-100 transition group-hover:border-sheinPink dark:bg-gray-800">
                                    @if($subcategory->image)
                                        <img src="{{ asset('storage/' . $subcategory->image) }}"
                                             alt="{{ $subcategory->name }}"
                                             class="h-full w-full object-cover">
                                    @else
                                        <div class="flex h-full w-full items-center justify-center">
                                            <i class="fa-solid fa-tag text-2xl text-gray-400"></i>
                                        </div>
                                    @endif
                                </div>
                                <span class="mt-2 block text-sm font-semibold text-gray-700 group-hover:text-sheinPink dark:text-gray-300">
                                    {{ $subcategory->name }}
                                </span>
                            </a>
                        @endforeach
                    </div>
                </div>
            @endif
        @endif

        @if($products->isEmpty())
            <p class="text-center text-gray-500 py-10">{{ request('search') || request('category') ? 'لا توجد منتجات مطابقة لبحثك.' : 'لا توجد منتجات حالياً.' }}</p>
        @else
            <div class="grid grid-cols-2 md:grid-cols-4 lg:grid-cols-5 gap-3 md:gap-4">
                @foreach($products as $product)
                    <div class="modern-product-card group relative flex flex-col" data-product-gallery>
                        
                        <a href="{{ route('products.show', $product->id) }}" class="block aspect-[3/4] bg-gray-100 dark:bg-gray-800 relative overflow-hidden rounded-t-2xl">
                            @if($product->images && count($product->images) > 0)
                                @foreach($product->images as $index => $img)
                                    <img src="{{ asset('storage/' . $img) }}" 
                                         alt="{{ $product->name }}"
                                         loading="lazy"
                                         class="absolute inset-0 w-full h-full object-cover transition-opacity duration-700 ease-in-out {{ $index === 0 ? 'opacity-100 z-10' : 'opacity-0 z-0' }}"
                                         data-gallery-image>
                                @endforeach
                            @else
                                <div class="w-full h-full flex items-center justify-center"><i class="fa-solid fa-image text-4xl text-gray-300"></i></div>
                            @endif

                            @if($product->on_sale)
                                <span class="absolute top-2 right-2 bg-sheinPink text-white text-[10px] font-bold px-2 py-1 rounded-sm z-20">
                                    -{{ $product->discount_percent }}%
                                </span>
                            @endif

                            @if($product->stock <= 0)
                                <span class="absolute bottom-2 right-2 bg-gray-900/80 text-white text-[10px] font-bold px-2 py-1 rounded-sm z-20">نفذت الكمية</span>
                            @endif

                            @if($product->images && count($product->images) > 1)
                                <div class="absolute inset-0 flex items-center justify-between px-3 opacity-0 group-hover:opacity-100 transition-opacity duration-300 z-30 pointer-events-none">
                                    <button type="button" data-gallery-prev
                                            class="w-8 h-8 rounded-full bg-black/20 backdrop-blur-md border border-white/30 text-white flex items-center justify-center hover:bg-white hover:text-black transition-colors duration-300 pointer-events-auto shadow-lg">
                                        <i class="fa-solid fa-chevron-left text-[10px]"></i>
                                    </button>
                                    <button type="button" data-gallery-next
                                            class="w-8 h-8 rounded-full bg-black/20 backdrop-blur-md border border-white/30 text-white flex items-center justify-center hover:bg-white hover:text-black transition-colors duration-300 pointer-events-auto shadow-lg">
                                        <i class="fa-solid fa-chevron-right text-[10px]"></i>
                                    </button>
                                </div>
                            @endif
                        </a>

                        <form action="{{ route('wishlist.toggle', $product->id) }}" method="POST" class="absolute top-2 left-2 z-20">
                            @csrf
                            <button type="submit" class="w-8 h-8 bg-white/80 dark:bg-gray-800/80 backdrop-blur-sm rounded-full flex items-center justify-center shadow-sm hover:scale-110 transition" title="أضف للمفضلة">
                                <i class="{{ in_array($product->id, $userWishlist) ? 'fa-solid fa-heart text-sheinPink' : 'fa-regular fa-heart text-gray-600 dark:text-gray-300' }}"></i>
                            </button>
                        </form>
                        
                        <div class="p-3 mt-auto">
                            <a href="{{ route('products.show', $product->id) }}">
                                <h3 class="text-sm text-gray-800 dark:text-gray-200 truncate group-hover:text-sheinPink transition">{{ $product->name }}</h3>
                            </a>
                            <div class="flex items-center gap-2 mt-1">
                                @if($product->on_sale)
                                    <span class="text-sm font-bold text-sheinPink">{{ number_format($product->sale_price, 0) }} د.ع</span>
                                    <span class="text-xs text-gray-400 line-through">{{ number_format($product->price, 0) }} د.ع</span>
                                @else
                                    <span class="text-sm font-bold text-gray-900 dark:text-white">{{ number_format($product->price, 0) }} د.ع</span>
                                @endif
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
            
            <div class="mt-10 flex justify-center">
                {{ $products->links('pagination::tailwind') }}
            </div>
        @endif
    </div>

@endsection