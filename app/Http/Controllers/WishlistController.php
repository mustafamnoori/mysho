<?php

namespace App\Http\Controllers;

use App\Models\Wishlist;
use App\Models\Product;
use Illuminate\Support\Facades\Auth;

class WishlistController extends Controller
{
    // عرض صفحة المفضلة
    public function index()
    {
        $wishlists = Wishlist::with('product')
            ->whereHas('product')
            ->where('user_id', Auth::id())
            ->latest()
            ->get();

        return view('wishlist.index', compact('wishlists'));
    }

    // إضافة أو إزالة منتج من المفضلة (Toggle)
    public function toggle(Product $product)
    {
        $userId = Auth::id();
        
        $deleted = Wishlist::where('user_id', $userId)
            ->where('product_id', $product->id)
            ->delete();

        if ($deleted) {
            return redirect()->back()->with('success', 'تم إزالة المنتج من المفضلة.');
        }

        Wishlist::firstOrCreate([
            'user_id'    => $userId,
            'product_id' => $product->id,
        ]);

        return redirect()->back()->with('success', 'تم إضافة المنتج إلى المفضلة!');
    }
}
