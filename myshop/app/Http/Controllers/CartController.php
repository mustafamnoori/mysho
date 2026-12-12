<?php

namespace App\Http\Controllers;

use App\Models\Coupon;
use App\Models\Product;
use App\Services\CartService;
use Illuminate\Http\Request;

class CartController extends Controller
{
    public function index(CartService $cartService)
    {
        $summary = $cartService->summary();

        return view('cart.index', [
            'cart'       => $summary['cart'],
            'notices'    => $summary['notices'],
            'total'      => $summary['subtotal'],
            'discount'   => $summary['discount'],
            'couponCode' => $summary['couponCode'],
            'finalTotal' => $summary['total'],
        ]);
    }

    public function add(Request $request, Product $product)
    {
        if ($product->stock <= 0) {
            return redirect()->back()->with('error', 'عذراً، هذا المنتج نفد من المخزون.');
        }

        $cart = session()->get('cart', []);
        $currentQty = $cart[$product->id]['quantity'] ?? 0;

        if ($currentQty >= $product->stock) {
            return redirect()->back()->with('error', 'لا يمكنك إضافة أكثر من الكمية المتوفرة (' . $product->stock . ').');
        }

        $cart[$product->id] = [
            'name'     => $product->name,
            'quantity' => $currentQty + 1,
            'price'    => (float) $product->final_price,
            'stock'    => (int) $product->stock,
            'image'    => is_array($product->images) ? ($product->images[0] ?? null) : null,
        ];

        session()->put('cart', $cart);

        return redirect()->back()->with('success', 'تمت إضافة المنتج إلى السلة بنجاح!');
    }

    public function update(Request $request)
    {
        $data = $request->validate([
            'id'       => 'required|integer',
            'quantity' => 'required|integer|min:1',
        ]);

        $cart = session()->get('cart', []);

        if (! isset($cart[$data['id']])) {
            return redirect()->back();
        }

        $product = Product::find($data['id']);
        if (! $product) {
            unset($cart[$data['id']]);
            session()->put('cart', $cart);

            return redirect()->back()->with('error', 'هذا المنتج لم يعد متوفراً وتمت إزالته من السلة.');
        }

        $quantity = min($data['quantity'], max(1, $product->stock));
        $cart[$data['id']]['quantity'] = $quantity;
        session()->put('cart', $cart);

        if ($data['quantity'] > $product->stock) {
            return redirect()->back()->with('error', 'الكمية المتوفرة من هذا المنتج هي ' . $product->stock . ' فقط.');
        }

        return redirect()->back()->with('success', 'تم تحديث الكمية.');
    }

    public function remove($id)
    {
        $cart = session()->get('cart', []);

        if (isset($cart[$id])) {
            unset($cart[$id]);
            session()->put('cart', $cart);
        }

        return redirect()->back()->with('success', 'تم حذف المنتج من السلة!');
    }

    // تطبيق الكوبون
    public function applyCoupon(Request $request, CartService $cartService)
    {
        $request->validate(['code' => 'required|string']);

        $coupon = Coupon::where('code', strtoupper(trim($request->code)))->first();

        if (! $coupon) {
            return redirect()->back()->with('error', 'كود الخصم غير صحيح.');
        }

        if ($coupon->isExpired()) {
            return redirect()->back()->with('error', 'هذا الكوبون منتهي الصلاحية.');
        }

        if ($coupon->isExhausted()) {
            return redirect()->back()->with('error', 'تم استخدام هذا الكوبون بالحد الأقصى المسموح.');
        }

        $subtotal = $cartService->summary()['subtotal'];

        if ($subtotal < (float) $coupon->min_order) {
            return redirect()->back()->with('error', 'الحد الأدنى للطلب لاستخدام هذا الكوبون هو $' . $coupon->min_order);
        }

        session()->put('coupon', $coupon->code);

        return redirect()->back()->with('success', 'تم تطبيق كود الخصم بنجاح!');
    }

    // إزالة الكوبون
    public function removeCoupon()
    {
        session()->forget('coupon');

        return redirect()->back()->with('success', 'تم إزالة كود الخصم.');
    }
}
