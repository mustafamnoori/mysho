<?php

namespace App\Http\Controllers;

use App\Models\Order;
use Illuminate\Support\Facades\Auth;

class OrderInvoiceController extends Controller
{
    public function show(Order $order)
    {
        // السماح للمشرف أو لصاحب الطلب فقط برؤية الفاتورة
        if (Auth::user()->role !== 'admin' && $order->user_id !== Auth::id()) {
            abort(403);
        }

        $order->load('items.product', 'user', 'coupon');

        // حساب المجموع الفرعي للمنتجات والخصومات للعرض في الفاتورة
        $subtotal = (float) $order->items->sum(fn ($item) => $item->price * $item->quantity);
        $shipping = (float) ($order->shipping_cost ?? 0);
        $pointsDiscount = max(0, round((float) ($order->points_discount ?? 0), 2));
        $giftCardDiscount = max(0, round((float) ($order->gift_card_discount ?? 0), 2));
        $freeShippingDiscount = 0.0;

        if ($order->coupon_discount !== null) {
            $couponDiscount = max(0, round((float) $order->coupon_discount, 2));
            $freeShippingDiscount = $order->coupon_free_shipping ? $shipping : 0.0;
            $discount = round($couponDiscount + $freeShippingDiscount + $pointsDiscount + $giftCardDiscount, 2);
        } else {
            // طلبات قديمة أُنشئت قبل إضافة أعمدة تفصيل الكوبون.
            $discount = max(0, round(($subtotal + $shipping) - (float) $order->total, 2));
            $pointsDiscount = min($discount, $pointsDiscount);
            $remaining = max(0, round($discount - $pointsDiscount, 2));
            $giftCardDiscount = min($remaining, $giftCardDiscount);
            $couponDiscount = max(0, round($remaining - $giftCardDiscount, 2));
        }

        return view('orders.invoice', compact(
            'order',
            'subtotal',
            'shipping',
            'discount',
            'pointsDiscount',
            'couponDiscount',
            'giftCardDiscount',
            'freeShippingDiscount'
        ));
    }
}
