@extends('layouts.store')

@section('title', $product->name . ' | متجري')

@section('content')
    <div class="container mx-auto px-4 py-4 text-sm text-gray-500 dark:text-gray-400">
        <a href="{{ route('products.index') }}" class="hover:text-sheinPink">الرئيسية</a> 
        <span class="mx-2">/</span> 
        @if($product->category)
            <a href="{{ route('products.index', ['category' => $product->category_id]) }}" class="hover:text-sheinPink">{{ $product->category->name }}</a>
            <span class="mx-2">/</span> 
        @endif
        <span class="text-gray-800 dark:text-white font-semibold">{{ $product->name }}</span>
    </div>

    <div class="container mx-auto px-4 pb-16">
        <div class="flex flex-col md:flex-row gap-8 lg:gap-12">
            
            <!-- قسم معرض الصور -->
            <div class="w-full md:w-1/2" x-data="{ 
                currentIndex: 0,
                nextImage() {
                    if ({{ $product->images ? count($product->images) : 0 }} > 0) {
                        this.currentIndex = (this.currentIndex < {{ $product->images ? count($product->images) - 1 : 0 }}) ? this.currentIndex + 1 : 0;
                    }
                },
                prevImage() {
                    if ({{ $product->images ? count($product->images) : 0 }} > 0) {
                        this.currentIndex = (this.currentIndex > 0) ? this.currentIndex - 1 : {{ $product->images ? count($product->images) - 1 : 0 }};
                    }
                }
            }">
                
                <div class="relative aspect-[3/4] bg-gray-100 dark:bg-gray-800 rounded-sm overflow-hidden shadow-sm mb-4 group">
                    @if($product->images && count($product->images) > 0)
                        @foreach($product->images as $index => $img)
                            <img src="{{ asset('storage/' . $img) }}" 
                                 alt="{{ $product->name }}" 
                                 loading="lazy"
                                 class="absolute inset-0 w-full h-full object-cover transition-opacity duration-700 ease-in-out"
                                 :class="currentIndex === {{ $index }} ? 'opacity-100 z-10' : 'opacity-0 z-0'">
                        @endforeach

                        @if(count($product->images) > 1)
                            <div class="absolute inset-0 flex items-center justify-between px-4 opacity-0 group-hover:opacity-100 transition-opacity duration-300 z-20 pointer-events-none">
                                <button @click="nextImage()" class="w-10 h-10 rounded-full bg-black/20 backdrop-blur-md border border-white/30 text-white flex items-center justify-center hover:bg-white hover:text-black transition-colors duration-300 pointer-events-auto shadow-lg">
                                    <i class="fa-solid fa-chevron-right"></i>
                                </button>
                                <button @click="prevImage()" class="w-10 h-10 rounded-full bg-black/20 backdrop-blur-md border border-white/30 text-white flex items-center justify-center hover:bg-white hover:text-black transition-colors duration-300 pointer-events-auto shadow-lg">
                                    <i class="fa-solid fa-chevron-left"></i>
                                </button>
                            </div>
                        @endif
                    @else
                        <div class="w-full h-full flex items-center justify-center">
                            <i class="fa-solid fa-image text-8xl text-gray-300 dark:text-gray-600"></i>
                        </div>
                    @endif
                    
                    @if($product->on_sale)
                        <span class="absolute top-4 right-4 bg-sheinPink text-white text-sm font-bold px-3 py-1.5 rounded-sm tracking-wider shadow-md z-30">
                            خصم {{ $product->discount_percent }}%
                        </span>
                    @endif
                </div>

                @if($product->images && count($product->images) > 1)
                    <div class="flex gap-2 overflow-x-auto pb-2 scrollbar-hide">
                        @foreach($product->images as $index => $img)
                            <button @click="currentIndex = {{ $index }}" 
                                    class="w-20 h-24 flex-shrink-0 rounded-md overflow-hidden border-2 transition-colors duration-300"
                                    :class="currentIndex === {{ $index }} ? 'border-sheinPink shadow-md' : 'border-transparent opacity-60 hover:opacity-100'">
                                <img src="{{ asset('storage/' . $img) }}" class="w-full h-full object-cover" loading="lazy">
                            </button>
                        @endforeach
                    </div>
                @endif
            </div>

            <!-- قسم التفاصيل -->
            <div class="w-full md:w-1/2 flex flex-col">
                <h1 class="text-2xl md:text-3xl font-extrabold text-gray-900 dark:text-white mb-4 leading-snug">
                    {{ $product->name }}
                </h1>

                <div class="flex items-end gap-3 mb-6 bg-sheinLight dark:bg-gray-800 p-4 rounded-lg">
                    @if($product->on_sale)
                        <span class="text-3xl md:text-4xl font-extrabold text-sheinPink">{{ number_format($product->sale_price, 0) }} د.ع</span>
                        <span class="text-lg text-gray-400 line-through mb-1">{{ number_format($product->price, 0) }} د.ع</span>
                    @else
                        <span class="text-3xl md:text-4xl font-extrabold text-gray-900 dark:text-white">{{ number_format($product->price, 0) }} د.ع</span>
                    @endif
                </div>

                <div class="mb-6 flex items-center gap-2">
                    @if($product->stock > 0)
                        <span class="w-3 h-3 rounded-full bg-green-500 inline-block"></span>
                        <span class="text-sm font-bold text-green-600 dark:text-green-400">متوفر في المخزون ({{ $product->stock }} قطعة)</span>
                    @else
                        <span class="w-3 h-3 rounded-full bg-red-500 inline-block"></span>
                        <span class="text-sm font-bold text-red-600 dark:text-red-400">نفذت الكمية</span>
                    @endif
                </div>

                <div class="mb-8 border-t border-gray-200 dark:border-gray-700 pt-6">
                    <h3 class="text-lg font-bold text-gray-900 dark:text-white mb-3">تفاصيل المنتج</h3>
                    <p class="text-gray-600 dark:text-gray-400 leading-relaxed text-sm md:text-base">
                        {{ $product->description ?? 'لا يوجد وصف مفصل لهذا المنتج حالياً.' }}
                    </p>
                </div>

                <div class="mt-auto sticky bottom-4 bg-white dark:bg-sheinDark p-4 md:p-0 md:static md:bg-transparent shadow-[0_-4px_6px_-1px_rgba(0,0,0,0.1)] md:shadow-none z-40">
                    <form action="{{ route('cart.add', $product->id) }}" method="POST" class="flex gap-4">
                        @csrf
                        <button type="submit" 
                                class="w-full bg-sheinPink hover:bg-red-600 text-white text-lg font-bold py-4 rounded-full transition shadow-lg flex justify-center items-center gap-2 {{ $product->stock == 0 ? 'opacity-50 cursor-not-allowed' : '' }}"
                                {{ $product->stock == 0 ? 'disabled' : '' }}>
                            <i class="fa-solid fa-bag-shopping"></i> 
                            {{ $product->stock > 0 ? 'إضافة إلى السلة' : 'غير متوفر' }}
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <!-- منتجات مشابهة -->
    @if($relatedProducts->count() > 0)
        <div class="bg-sheinLight dark:bg-gray-900 py-12 mt-8 border-t border-gray-200 dark:border-gray-800">
            <div class="container mx-auto px-4">
                <h2 class="text-2xl font-bold mb-6 text-gray-800 dark:text-white">قد يعجبك أيضاً</h2>
                
                <div class="grid grid-cols-2 md:grid-cols-4 lg:grid-cols-5 gap-3 md:gap-4">
                    @foreach($relatedProducts as $related)
                        <div class="group flex flex-col bg-white dark:bg-sheinDark rounded-sm shadow-sm hover:shadow-md transition">
                            <a href="{{ route('products.show', $related->id) }}" class="relative aspect-[3/4] bg-gray-100 dark:bg-gray-800 overflow-hidden">
                                @if($related->images && isset($related->images[0]))
                                    <img src="{{ asset('storage/' . $related->images[0]) }}" alt="{{ $related->name }}" loading="lazy" class="w-full h-full object-cover group-hover:scale-105 transition duration-500">
                                @else
                                    <div class="w-full h-full flex items-center justify-center"><i class="fa-solid fa-image text-4xl text-gray-300"></i></div>
                                @endif
                                
                                @if($related->on_sale)
                                    <span class="absolute top-2 right-2 bg-sheinPink text-white text-[10px] font-bold px-2 py-1 rounded-sm">تخفيض</span>
                                @endif
                            </a>
                            
                            <div class="p-2 md:p-3">
                                <h3 class="text-sm text-gray-800 dark:text-gray-200 truncate">{{ $related->name }}</h3>
                                <div class="flex items-center gap-2 mt-1">
                                    @if($related->on_sale)
                                        <span class="text-sm font-bold text-sheinPink">{{ number_format($related->sale_price, 0) }} د.ع</span>
                                        <span class="text-xs text-gray-400 line-through">{{ number_format($related->price, 0) }} د.ع</span>
                                    @else
                                        <span class="text-sm font-bold text-gray-900 dark:text-white">{{ number_format($related->price, 0) }} د.ع</span>
                                    @endif
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    @endif
@endsection