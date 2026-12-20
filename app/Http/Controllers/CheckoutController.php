<?php

namespace App\Http\Controllers;

use App\Models\Coupon;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\ShippingZone;
use App\Services\CartService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use RuntimeException;

class CheckoutController extends Controller
{
    public function index(CartService $cartService)
    {
        $summary = $cartService->summary();

        if (empty($summary['cart'])) {
            return redirect()->route('cart.index')->with('error', 'سلتك فارغة، أضف منتجات أولاً.');
        }

        $shippingZones = ShippingZone::where('is_active', true)->orderBy('city')->get();

        return view('checkout.index', [
            'cart'          => $summary['cart'],
            'notices'       => array_merge($summary['notices'], session('notices', [])),
            'total'         => $summary['subtotal'],
            'discount'      => $summary['discount'],
            'couponCode'    => $summary['couponCode'],
            'finalTotal'    => $summary['total'],
            'shippingZones' => $shippingZones,
        ]);
    }

    public function store(Request $request, CartService $cartService)
    {
        $request->validate([
            'name'             => 'required|string|max:255',
            'phone'            => 'required|string|max:20',
            'shipping_zone_id' => 'required|exists:shipping_zones,id',
            'address'          => 'required|string|max:1000',
        ]);

        $zone = ShippingZone::where('id', $request->shipping_zone_id)
            ->where('is_active', true)
            ->firstOrFail();

        $summary = $cartService->summary();

        if (empty($summary['cart'])) {
            return redirect()->route('cart.index')
                ->with('error', 'سلتك فارغة أو لم تعد منتجاتها متوفرة.');
        }

        if (! empty($summary['notices'])) {
            return redirect()->route('checkout.index')
                ->withInput()
                ->with('notices', $summary['notices']);
        }

        $shippingCost = (float) $zone->cost;

        try {
            $order = DB::transaction(function () use ($request, $summary, $zone, $shippingCost) {
                $products = Product::whereIn('id', array_keys($summary['cart']))
                    ->lockForUpdate()
                    ->get()
                    ->keyBy('id');

                $freshSubtotal = 0.0;

                foreach ($summary['cart'] as $id => $details) {
                    $product = $products->get($id);

                    if (! $product || $product->stock < $details['quantity']) {
                        throw new RuntimeException("الكمية المطلوبة من «{$details['name']}» لم تعد متوفرة.");
                    }

                    $details['price'] = (float) $product->final_price;
                    $summary['cart'][$id] = $details;
                    $freshSubtotal += $details['price'] * $details['quantity'];
                }

                $freshSubtotal = round($freshSubtotal, 2);
                $freshDiscount = 0.0;

                if ($summary['couponCode']) {
                    $coupon = Coupon::where('code', $summary['couponCode'])->lockForUpdate()->first();

                    if (! $coupon || $coupon->isExhausted()) {
                        throw new RuntimeException('عذراً، كود الخصم لم يعد صالحاً للاستخدام.');
                    }

                    if ($coupon->isExpired()) {
                        throw new RuntimeException('عذراً، كود الخصم منتهي الصلاحية.');
                    }

                    if ($freshSubtotal < (float) $coupon->min_order) {
                        throw new RuntimeException('عذراً، لم يعد المجموع مؤهلاً للكوبون المستخدم.');
                    }

                    $freshDiscount = $coupon->discount_type === 'percent'
                        ? round(($freshSubtotal * (float) $coupon->value) / 100, 2)
                        : (float) $coupon->value;
                    $freshDiscount = min($freshDiscount, $freshSubtotal);
                    $coupon->increment('used_count');
                }

                $grandTotal = round(max(0, $freshSubtotal - $freshDiscount) + $shippingCost, 2);

                $order = Order::create([
                    'user_id'          => Auth::id(),
                    'order_number'     => 'ORD-' . now()->format('ymd') . '-' . strtoupper(Str::random(6)),
                    'total'            => $grandTotal,
                    'shipping_cost'    => $shippingCost,
                    'status'           => 'pending',
                    'shipping_address' => [
                        'name'    => $request->name,
                        'phone'   => $request->phone,
                        'city'    => $zone->city,
                        'address' => $request->address,
                    ],
                    'payment_method'   => 'Cash on Delivery',
                    'coupon_code'      => $summary['couponCode'],
                ]);

                foreach ($summary['cart'] as $id => $details) {
                    OrderItem::create([
                        'order_id'   => $order->id,
                        'product_id' => $id,
                        'quantity'   => $details['quantity'],
                        'price'      => $details['price'],
                    ]);

                    $products->get($id)->decrement('stock', $details['quantity']);
                }

                return $order;
            });
        } catch (RuntimeException $e) {
            return redirect()->route('cart.index')->with('error', $e->getMessage());
        } catch (\Throwable $e) {
            Log::error('Checkout failed: ' . $e->getMessage(), ['exception' => $e]);

            return back()->withInput()->with('error', 'حدث خطأ أثناء إتمام الطلب. يرجى المحاولة مرة أخرى.');
        }

        session()->forget(['cart', 'coupon']);

        return redirect()->route('checkout.success', $order->id);
    }

    public function success($orderId)
    {
        $query = Order::with('items.product');

        if (Auth::user()->role !== 'admin') {
            $query->where('user_id', Auth::id());
        }

        $order = $query->findOrFail($orderId);

        return view('checkout.success', compact('order'));
    }
}
