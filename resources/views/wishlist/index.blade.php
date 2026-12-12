@extends('layouts.store')

@section('title', 'قائمة المفضلة | متجري')

@section('content')
    <div class="container mx-auto px-4 py-12">
        <h1 class="text-3xl font-extrabold text-gray-900 dark:text-white mb-8">قائمة المفضلة</h1>

        @if($wishlists->isEmpty())
            <div class="bg-white dark:bg-sheinDark p-16 text-center rounded-2xl shadow-sm border border-gray-100 dark:border-gray-800">
                <i class="fa-regular fa-heart text-6xl text-gray-300 dark:text-gray-600 mb-6"></i>
                <h2 class="text-2xl font-bold text-gray-800 dark:text-white mb-4">قائمة المفضلة فارغة</h2>
                <p class="text-gray-500 dark:text-gray-400 mb-8">لم تقم بإضافة أي منتجات إلى مفضلتك حتى الآن.</p>
                <a href="{{ route('products.index') }}" class="inline-block bg-sheinPink hover:bg-red-600 text-white px-8 py-3 rounded-xl font-bold transition shadow-lg">تصفح المنتجات</a>
            </div>
        @else
            <div class="grid grid-cols-2 md:grid-cols-4 lg:grid-cols-5 gap-4">
                @foreach($wishlists as $item)
                    @if($item->product)
                        <div class="group relative flex flex-col bg-white dark:bg-sheinDark rounded-sm">
                            <a href="{{ route('products.show', $item->product->id) }}" class="relative aspect-[3/4] bg-gray-100 dark:bg-gray-800 overflow-hidden">
                                @if($item->product->images && isset($item->product->images[0]))
                                    <img src="{{ asset('storage/' . $item->product->images[0]) }}" alt="{{ $item->product->name }}" loading="lazy" class="w-full h-full object-cover group-hover:opacity-80 transition-opacity duration-300">
                                @else
                                    <div class="w-full h-full flex items-center justify-center"><i class="fa-solid fa-image text-4xl text-gray-300"></i></div>
                                @endif
                            </a>
                            
                            <form action="{{ route('wishlist.toggle', $item->product->id) }}" method="POST" class="absolute top-2 left-2 z-10">
                                @csrf
                                <button type="submit" class="w-8 h-8 bg-white/80 dark:bg-gray-800/80 backdrop-blur-sm rounded-full flex items-center justify-center shadow-sm hover:scale-110 transition" title="إزالة من المفضلة">
                                    <i class="fa-solid fa-heart text-sheinPink"></i>
                                </button>
                            </form>

                            <div class="p-3 mt-auto">
                                <h3 class="text-sm text-gray-800 dark:text-gray-200 truncate">{{ $item->product->name }}</h3>
                                <div class="flex items-center justify-between mt-2">
                                    <span class="text-sm font-bold text-sheinPink">{{ number_format($item->product->final_price, 0) }} د.ع</span>
                                    <form action="{{ route('cart.add', $item->product->id) }}" method="POST">
                                        @csrf
                                        <button type="submit" class="w-8 h-8 bg-gray-100 dark:bg-gray-800 rounded-full flex items-center justify-center hover:bg-sheinPink hover:text-white transition" title="أضف للسلة">
                                            <i class="fa-solid fa-cart-plus text-sm"></i>
                                        </button>
                                    </form>
                                </div>
                            </div>
                        </div>
                    @endif
                @endforeach
            </div>
        @endif
    </div>
@endsection