@extends('layouts.store')

@section('title', $product->name . ' | متجري')

@section('content')
    <div class="container mx-auto px-4 py-5 text-sm text-gray-500 dark:text-gray-400">
        <a href="{{ route('products.index') }}" class="hover:text-sheinPink">الرئيسية</a> 
        <span class="mx-2">/</span> 
        @if($product->category)
            <a href="{{ route('products.index', ['category' => $product->category_id]) }}" class="hover:text-sheinPink">{{ $product->category->name }}</a>
            <span class="mx-2">/</span> 
        @endif
        <span class="text-gray-800 dark:text-white font-semibold">{{ $product->name }}</span>
    </div>

    <div class="container mx-auto px-4 pb-16">
        <div class="grid grid-cols-1 gap-8 md:grid-cols-2 lg:gap-14">
            
            <!-- قسم معرض الصور -->
            <div data-product-gallery>
                
                <div class="relative mb-4 aspect-[3/4] overflow-hidden rounded-3xl bg-gray-100 shadow-[0_16px_45px_rgba(15,23,42,0.10)] dark:bg-gray-800 group">
                    @if($product->images && count($product->images) > 0)
                        @foreach($product->images as $index => $img)
                            <img src="{{ asset('storage/' . $img) }}" 
                                 alt="{{ $product->name }}" 
                                 loading="lazy"
                                 class="absolute inset-0 w-full h-full object-cover transition-opacity duration-700 ease-in-out {{ $index === 0 ? 'opacity-100 z-10' : 'opacity-0 z-0' }}"
                                 data-gallery-image>
                        @endforeach

                        @if(count($product->images) > 1)
                            <div class="absolute inset-0 flex items-center justify-between px-4 opacity-0 group-hover:opacity-100 transition-opacity duration-300 z-20 pointer-events-none">
                                <button type="button" data-gallery-next class="w-10 h-10 rounded-full bg-black/20 backdrop-blur-md border border-white/30 text-white flex items-center justify-center hover:bg-white hover:text-black transition-colors duration-300 pointer-events-auto shadow-lg">
                                    <i class="fa-solid fa-chevron-right"></i>
                                </button>
                                <button type="button" data-gallery-prev class="w-10 h-10 rounded-full bg-black/20 backdrop-blur-md border border-white/30 text-white flex items-center justify-center hover:bg-white hover:text-black transition-colors duration-300 pointer-events-auto shadow-lg">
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
                    <div class="flex gap-3 overflow-x-auto pb-2 scrollbar-hide">
                        @foreach($product->images as $index => $img)
                            <button type="button" data-gallery-thumb
                                    class="h-24 w-20 flex-shrink-0 overflow-hidden rounded-xl border-2 transition-all duration-300 {{ $index === 0 ? 'border-sheinPink shadow-md' : 'border-transparent opacity-60 hover:opacity-100' }}">
                                <img src="{{ asset('storage/' . $img) }}" class="w-full h-full object-cover" loading="lazy">
                            </button>
                        @endforeach
                    </div>
                @endif
            </div>

            <!-- قسم التفاصيل -->
            <div class="flex flex-col">
                @if($product->category)
                    <a href="{{ route('products.index', ['category' => $product->category_id]) }}#products-grid"
                       class="mb-3 w-fit rounded-full bg-sheinPink/10 px-3 py-1.5 text-xs font-bold text-sheinPink dark:bg-sheinPink/15">
                        {{ $product->category->name }}
                    </a>
                @endif

                <h1 class="mb-5 text-2xl font-extrabold leading-tight text-gray-900 md:text-4xl dark:text-white">
                    {{ $product->name }}
                </h1>

                <div class="mb-5 flex items-end gap-3 rounded-2xl border border-gray-100 bg-white p-5 shadow-[0_8px_30px_rgba(15,23,42,0.05)] dark:border-white/10 dark:bg-[#262626]">
                    @if($product->on_sale)
                        <span class="text-3xl font-extrabold text-sheinPink md:text-4xl">{{ number_format($product->sale_price, 0) }} د.ع</span>
                        <span class="mb-1 text-base text-gray-400 line-through md:text-lg">{{ number_format($product->price, 0) }} د.ع</span>
                    @else
                        <span class="text-3xl font-extrabold text-gray-900 md:text-4xl dark:text-white">{{ number_format($product->price, 0) }} د.ع</span>
                    @endif
                </div>

                <div class="mb-5 flex items-center gap-3 rounded-2xl border border-gray-100 bg-white px-5 py-4 dark:border-white/10 dark:bg-[#262626]">
                    @if($product->stock > 0)
                        <span class="w-3 h-3 rounded-full bg-green-500 inline-block"></span>
                        <span class="text-sm font-bold text-green-600 dark:text-green-400">متوفر في المخزون</span>
                        <span class="mr-auto text-sm font-bold text-gray-500 dark:text-gray-300">{{ $product->stock }} قطعة</span>
                    @else
                        <span class="w-3 h-3 rounded-full bg-red-500 inline-block"></span>
                        <span class="text-sm font-bold text-red-600 dark:text-red-400">نفذت الكمية</span>
                    @endif
                </div>

                <div class="mb-5 overflow-hidden rounded-2xl border border-gray-100 bg-white dark:border-white/10 dark:bg-[#262626]">
                    <div class="border-b border-gray-100 px-5 py-4 dark:border-white/10">
                        <h2 class="text-lg font-extrabold text-gray-900 dark:text-white">تفاصيل المنتج</h2>
                    </div>
                    <div class="space-y-3 px-5 py-5">
                        @if($product->description)
                            @foreach(preg_split('/\r\n|\r|\n/', trim($product->description)) as $line)
                                @if(trim($line) !== '')
                                    <div class="flex items-start gap-3 border-b border-gray-100 pb-3 last:border-b-0 last:pb-0 dark:border-white/10">
                                        <span class="mt-2 h-1.5 w-1.5 flex-shrink-0 rounded-full bg-sheinPink"></span>
                                        @if(str_contains($line, ':'))
                                            @php [$detailLabel, $detailValue] = array_map('trim', explode(':', $line, 2)); @endphp
                                            <div class="flex min-w-0 flex-1 flex-col">
                                                <span class="text-xs font-bold text-sheinPink">{{ $detailLabel }}</span>
                                                <span class="mt-1 text-sm leading-7 text-gray-600 md:text-base dark:text-gray-300">{{ $detailValue }}</span>
                                            </div>
                                        @else
                                            <p class="text-sm leading-7 text-gray-600 md:text-base dark:text-gray-300">{{ trim($line) }}</p>
                                        @endif
                                    </div>
                                @endif
                            @endforeach
                        @else
                            <p class="text-sm leading-7 text-gray-500 dark:text-gray-400">لا يوجد وصف مفصل لهذا المنتج حالياً.</p>
                        @endif
                    </div>
                </div>

                <div class="mt-auto sticky bottom-3 z-40 rounded-2xl border border-gray-100 bg-white/95 p-3 shadow-[0_-8px_30px_rgba(15,23,42,0.10)] backdrop-blur-xl md:static md:bg-transparent md:p-0 md:shadow-none dark:border-white/10 dark:bg-[#262626]/95">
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
                        <div class="modern-product-card group flex flex-col">
                            <a href="{{ route('products.show', $related->id) }}" class="relative aspect-[3/4] bg-gray-100 dark:bg-gray-800 overflow-hidden rounded-t-2xl">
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