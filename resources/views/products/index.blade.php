@extends('layouts.store')

@section('title', 'المنتجات | متجري')

@section('content')
    <!-- إصلاح أداء المفضلة -->
    @php
        $userWishlist = auth()->check() ? auth()->user()->wishlist->pluck('product_id')->toArray() : [];
    @endphp

    <!-- 1. اللافتات الإعلانية -->
    <div class="relative w-full h-[40vh] md:h-[60vh] bg-gray-200 dark:bg-gray-800 overflow-hidden">
        <div class="swiper mySwiper h-full">
            <div class="swiper-wrapper">
                <div class="swiper-slide relative">
                    <img src="https://images.unsplash.com/photo-1483985988355-763728e1935b?q=80&w=2070&auto=format&fit=crop" class="w-full h-full object-cover" alt="Sale Banner">
                    <div class="absolute inset-0 bg-black/40 flex items-center justify-center">
                        <div class="text-center text-white p-4">
                            <h2 class="text-3xl md:text-5xl font-extrabold mb-4">تخفيضات تصل إلى 70%</h2>
                            <a href="#products-grid" class="bg-sheinPink text-white px-8 py-3 rounded-full font-bold hover:bg-red-600 transition">تسوق الآن</a>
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
    <div class="bg-white dark:bg-sheinDark py-6 border-b border-gray-100 dark:border-gray-800">
        <div class="container mx-auto px-4">
            <h2 class="text-xl font-bold text-center mb-6 text-gray-800 dark:text-white">تسوق حسب الفئة</h2>
            <div class="flex justify-center gap-6 md:gap-10 overflow-x-auto pb-4 scrollbar-hide">
                <!-- إزالة الكاش لتفادي الأخطاء -->
                @foreach(\App\Models\Category::take(6)->get() as $cat)
                    <a href="{{ route('products.index', ['category' => $cat->id]) }}" class="flex flex-col items-center gap-2 group min-w-[80px]">
                        <div class="w-20 h-20 md:w-24 md:h-24 rounded-full bg-gray-100 dark:bg-gray-800 flex items-center justify-center overflow-hidden border-2 border-transparent group-hover:border-sheinPink transition">
                            <i class="fa-solid fa-tshirt text-3xl text-gray-400 group-hover:text-sheinPink transition"></i>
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

        @if($products->isEmpty())
            <p class="text-center text-gray-500 py-10">{{ request('search') || request('category') ? 'لا توجد منتجات مطابقة لبحثك.' : 'لا توجد منتجات حالياً.' }}</p>
        @else
            <div class="grid grid-cols-2 md:grid-cols-4 lg:grid-cols-5 gap-3 md:gap-4">
                @foreach($products as $product)
                    <div class="group relative flex flex-col bg-white dark:bg-sheinDark rounded-sm" x-data="{ activeImage: 0 }">
                        
                        <a href="{{ route('products.show', $product->id) }}" class="block aspect-[3/4] bg-gray-100 dark:bg-gray-800 relative overflow-hidden">
                            @if($product->images && count($product->images) > 0)
                                @foreach($product->images as $index => $img)
                                    <img src="{{ asset('storage/' . $img) }}" 
                                         alt="{{ $product->name }}"
                                         loading="lazy"
                                         class="absolute inset-0 w-full h-full object-cover transition-opacity duration-700 ease-in-out"
                                         :class="activeImage === {{ $index }} ? 'opacity-100' : 'opacity-0'">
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
                                    <button @click.prevent="activeImage = (activeImage > 0) ? activeImage - 1 : {{ count($product->images) - 1 }}" 
                                            class="w-8 h-8 rounded-full bg-black/20 backdrop-blur-md border border-white/30 text-white flex items-center justify-center hover:bg-white hover:text-black transition-colors duration-300 pointer-events-auto shadow-lg">
                                        <i class="fa-solid fa-chevron-left text-[10px]"></i>
                                    </button>
                                    <button @click.prevent="activeImage = (activeImage < {{ count($product->images) - 1 }}) ? activeImage + 1 : 0" 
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

    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/swiper@11/swiper-bundle.min.css" />
    <script src="https://cdn.jsdelivr.net/npm/swiper@11/swiper-bundle.min.js"></script>
    <script>
        var swiper = new Swiper(".mySwiper", {
            loop: true,
            autoplay: { delay: 3000, disableOnInteraction: false },
            pagination: { el: ".swiper-pagination", clickable: true },
            navigation: { nextEl: ".swiper-button-next", prevEl: ".swiper-button-prev" },
        });
    </script>
@endsection