<?php

namespace App\Http\Controllers;

use App\Models\Coupon;
use App\Models\GiftCard;
use App\Models\LoyaltySetting;
use App\Models\Product;
use App\Services\CartService;
use App\Services\GiftCardService;
use Illuminate\Http\Request;

class CartController extends Controller
{
    public function index(CartService $cartService, GiftCardService $giftCards)
    {
        $summary = $cartService->summary();
        $notices = $summary['notices'];

        $hadGiftCard = filled(session('gift_card_code'));
        $giftCard = $giftCards->resolveForSession();

        if ($hadGiftCard && ! $giftCard) {
            $notices[] = 'تم إلغاء بطاقة الهدايا المطبقة لأنها لم تعد صالحة للاستخدام.';
        }

        return view('cart.index', [
            'cart'       => $summary['cart'],
            'notices'    => $notices,
            'total'      => $summary['subtotal'],
            'discount'   => $summary['discount'],
            'couponCode' => $summary['couponCode'],
            'finalTotal' => $summary['total'],
            'loyaltySetting' => LoyaltySetting::current(),
            'giftCard'   => $giftCard,
        ]);
    }

    public function add(Request $request, Product $product)
    {
        $product->load('variants');

        $variantId = (int) $request->input('variant_id', 0);
        $variant = $variantId > 0 ? $product->variants->firstWhere('id', $variantId) : null;

        if ($product->variants->isNotEmpty() && ! $variant) {
            return redirect()->back()->with('error', 'يرجى اختيار المقاس واللون أولاً.');
        }

        $stock = $variant ? (int) $variant->stock : (int) $product->stock;

        if ($stock <= 0) {
            return redirect()->back()->with('error', 'عذراً، هذا الخيار نفد من المخزون.');
        }

        $cart = session()->get('cart', []);
        $key = $variant ? $product->id . ':' . $variant->id : (string) $product->id;
        $currentQty = $cart[$key]['quantity'] ?? 0;

        if ($currentQty >= $stock) {
            return redirect()->back()->with('error', 'لا يمكنك إضافة أكثر من الكمية المتوفرة (' . $stock . ').');
        }

        $cart[$key] = [
            'product_id'    => $product->id,
            'variant_id'    => $variant?->id,
            'variant_label' => $variant?->label,
            'name'          => $product->name,
            'quantity'      => $currentQty + 1,
            'price'         => (float) $product->final_price,
            'stock'         => $stock,
            'image'         => is_array($product->images) ? ($product->images[0] ?? null) : null,
        ];

        session()->put('cart', $cart);

        return redirect()->back()->with('success', 'تمت إضافة المنتج إلى السلة بنجاح!');
    }

    public function update(Request $request)
    {
        $data = $request->validate([
            'key'      => 'required|string',
            'quantity' => 'required|integer|min:1',
        ]);

        $cart = session()->get('cart', []);
        $key = $data['key'];

        if (! isset($cart[$key])) {
            return redirect()->back();
        }

        $item = $cart[$key];
        $productId = (int) ($item['product_id'] ?? explode(':', $key)[0]);
        $variantId = (int) ($item['variant_id'] ?? (explode(':', $key)[1] ?? 0));

        $product = Product::find($productId);
        if (! $product) {
            unset($cart[$key]);
            session()->put('cart', $cart);

            return redirect()->back()->with('error', 'هذا المنتج لم يعد متوفراً وتمت إزالته من السلة.');
        }

        $variant = $variantId > 0 ? $product->variants()->find($variantId) : null;

        if ($variantId > 0 && ! $variant) {
            unset($cart[$key]);
            session()->put('cart', $cart);

            return redirect()->back()->with('error', 'هذا الخيار لم يعد متوفراً وتمت إزالته من السلة.');
        }

        $stock = $variant ? (int) $variant->stock : (int) $product->stock;
        $quantity = min($data['quantity'], max(1, $stock));

        $cart[$key]['quantity'] = $quantity;
        $cart[$key]['stock'] = $stock;
        session()->put('cart', $cart);

        if ($data['quantity'] > $stock) {
            $label = $variant ? ' لهذا الخيار' : '';

            return redirect()->back()->with('error', 'الكمية المتوفرة' . $label . ' هي ' . $stock . ' فقط.');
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
            return redirect()->back()->withInput()->withErrors(['code' => 'كود الخصم غير صحيح.']);
        }

        if ($coupon->isExpired()) {
            return redirect()->back()->withInput()->withErrors(['code' => 'هذا الكوبون منتهي الصلاحية.']);
        }

        if ($coupon->isExhausted()) {
            return redirect()->back()->withInput()->withErrors(['code' => 'تم استخدام هذا الكوبون بالحد الأقصى المسموح.']);
        }

        $subtotal = $cartService->summary()['subtotal'];

        if ($subtotal < (float) $coupon->min_order) {
            return redirect()->back()->withInput()->withErrors(['code' => 'الحد الأدنى للطلب لاستخدام هذا الكوبون هو ' . number_format((float) $coupon->min_order, 0) . ' د.ع']);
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

    // تطبيق بطاقة هدايا على الطلب الحالي
    public function applyGiftCard(Request $request)
    {
        $request->validate([
            'gift_card_code' => 'required|string|max:32',
        ], [
            'gift_card_code.required' => 'أدخل كود بطاقة الهدايا أولاً.',
            'gift_card_code.max' => 'كود بطاقة الهدايا طويل جداً.',
        ], [
            'gift_card_code' => 'كود بطاقة الهدايا',
        ]);

        $code = GiftCard::normalizeCode($request->input('gift_card_code'));
        $card = GiftCard::where('code', $code)->first();

        if (! $card) {
            return redirect()->back()->withInput()->withErrors([
                'gift_card_code' => 'كود بطاقة الهدايا غير صحيح.',
            ]);
        }

        if ($card->status === GiftCard::STATUS_DISABLED) {
            return redirect()->back()->withInput()->withErrors([
                'gift_card_code' => 'بطاقة الهدايا هذه معطّلة حالياً.',
            ]);
        }

        if ($card->isExpired()) {
            return redirect()->back()->withInput()->withErrors([
                'gift_card_code' => 'بطاقة الهدايا هذه منتهية الصلاحية.',
            ]);
        }

        if ($card->status === GiftCard::STATUS_USED || (float) $card->balance <= 0.009) {
            return redirect()->back()->withInput()->withErrors([
                'gift_card_code' => 'رصيد بطاقة الهدايا هذه صفر.',
            ]);
        }

        session()->put('gift_card_code', $card->code);

        return redirect()->back()->with(
            'success',
            'تم تطبيق بطاقة الهدايا بنجاح! رصيدها المتاح ' . number_format((float) $card->balance, 0) . ' د.ع.'
        );
    }

    // إزالة بطاقة الهدايا المطبقة
    public function removeGiftCard()
    {
        session()->forget('gift_card_code');

        return redirect()->back()->with('success', 'تمت إزالة بطاقة الهدايا من الطلب.');
    }
}
