<?php

namespace App\Services;

use App\Models\Coupon;
use App\Models\Product;

/**
 * مكان واحد لحساب السلة والكوبون.
 * يقرأ الأسعار والمخزون والصور من قاعدة البيانات دائماً (وليس من الجلسة)
 * حتى لا يدفع العميل سعراً قديماً أو يشتري منتجاً محذوفاً/نافداً.
 */
class CartService
{
    /**
     * @return array{cart: array, notices: array, subtotal: float, discount: float, couponCode: ?string, total: float}
     */
    public function summary(): array
    {
        [$cart, $notices] = $this->refreshCart();

        $subtotal = 0;
        foreach ($cart as $item) {
            $subtotal += $item['price'] * $item['quantity'];
        }
        $subtotal = round($subtotal, 2);

        [$discount, $couponCode, $couponNotice] = $this->applyCoupon($subtotal);
        if ($couponNotice) {
            $notices[] = $couponNotice;
        }

        return [
            'cart'       => $cart,
            'notices'    => $notices,
            'subtotal'   => $subtotal,
            'discount'   => $discount,
            'couponCode' => $couponCode,
            'total'      => round($subtotal - $discount, 2),
        ];
    }

    private function refreshCart(): array
    {
        $cart = session()->get('cart', []);
        $notices = [];

        if (empty($cart)) {
            return [[], []];
        }

        $products = Product::whereIn('id', array_keys($cart))->get()->keyBy('id');
        $fresh = [];

        foreach ($cart as $id => $item) {
            $name = $item['name'] ?? 'منتج';
            $product = $products->get((int) $id);

            if (! $product) {
                $notices[] = "تمت إزالة «{$name}» من سلتك لأنه لم يعد متوفراً.";
                continue;
            }

            if ($product->stock <= 0) {
                $notices[] = "نفدت كمية «{$product->name}» وتمت إزالته من السلة.";
                continue;
            }

            $quantity = max(1, (int) ($item['quantity'] ?? 1));
            if ($quantity > $product->stock) {
                $quantity = $product->stock;
                $notices[] = "تم تعديل كمية «{$product->name}» إلى {$quantity} حسب المتوفر في المخزون.";
            }

            $fresh[$product->id] = [
                'name'     => $product->name,
                'quantity' => $quantity,
                'price'    => (float) $product->final_price,
                'stock'    => (int) $product->stock,
                'image'    => is_array($product->images) ? ($product->images[0] ?? null) : null,
            ];
        }

        session()->put('cart', $fresh);

        return [$fresh, $notices];
    }

    private function applyCoupon(float $subtotal): array
    {
        // هنا كنا نقرأ الكوبون كمصفوفة، لكننا نقرأه الآن كنص
        $sessionCoupon = session()->get('coupon');
        
        if (empty($sessionCoupon)) {
            return [0.0, null, null];
        }

        // السطر المعدل: نبحث عن الكوبون باستخدام النص مباشرة
        $coupon = Coupon::where('code', $sessionCoupon)->first();

        if (! $coupon) {
            session()->forget('coupon');
            return [0.0, null, "كود الخصم غير صحيح أو تم حذفه."];
        }

        if ($coupon->isExpired()) {
            session()->forget('coupon');
            return [0.0, null, "تم إلغاء كود الخصم ({$coupon->code}) لأنه منتهي الصلاحية."];
        }

        if ($coupon->isExhausted()) {
            session()->forget('coupon');
            return [0.0, null, "تم إلغاء كود الخصم ({$coupon->code}) لأنه وصل للحد الأقصى للاستخدام."];
        }

        if ($subtotal < (float) $coupon->min_order) {
            session()->forget('coupon');
            return [0.0, null, "تم إلغاء كود الخصم ({$coupon->code}) لأن المجموع أقل من الحد الأدنى (" . number_format($coupon->min_order, 0) . " د.ع)."];
        }

        // حساب الخصم
        $discount = 0.0;
        if ($coupon->discount_type === 'percent') {
            $discount = round(($subtotal * (float) $coupon->value) / 100, 2);
        } else {
            $discount = (float) $coupon->value;
        }

        // لا يجوز أن يتجاوز الخصم قيمة السلة نفسها
        $discount = min($discount, $subtotal);

        return [$discount, $coupon->code, null];
    }
}