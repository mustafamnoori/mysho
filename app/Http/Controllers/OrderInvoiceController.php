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

        $order->load('items.product', 'user');

        // حساب المجموع الفرعي للمنتجات والخصومات للعرض في الفاتورة
        $subtotal = $order->items->sum(fn ($item) => $item->price * $item->quantity);
        $shipping = (float) ($order->shipping_cost ?? 0);
        $discount = max(0, round(($subtotal + $shipping) - (float) $order->total, 2));
        $pointsDiscount = min($discount, max(0, round((float) ($order->points_discount ?? 0), 2)));
        $remaining = max(0, round($discount - $pointsDiscount, 2));
        $giftCardDiscount = min($remaining, max(0, round((float) ($order->gift_card_discount ?? 0), 2)));
        $couponDiscount = max(0, round($remaining - $giftCardDiscount, 2));

        return view('orders.invoice', compact('order', 'subtotal', 'shipping', 'discount', 'pointsDiscount', 'couponDiscount', 'giftCardDiscount'));
    }
}
