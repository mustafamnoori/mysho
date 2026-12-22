<?php

namespace App\Http\Controllers;

use App\Models\Coupon;
use App\Models\GiftCard;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\ShippingZone;
use App\Models\User;
use App\Services\CartService;
use App\Services\CouponService;
use App\Services\GiftCardService;
use App\Services\LoyaltyService;
use App\Services\ReferralService;
use App\Services\StoreMailer;
use App\Services\WhatsApp\WhatsAppNotifier;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use RuntimeException;

class CheckoutController extends Controller
{
    public function index(Request $request, CartService $cartService, LoyaltyService $loyaltyService, GiftCardService $giftCards)
    {
        $summary = $cartService->summary();

        if (empty($summary['cart'])) {
            return redirect()->route('cart.index')->with('error', 'سلتك فارغة، أضف منتجات أولاً.');
        }

        $shippingZones = ShippingZone::where('is_active', true)->orderBy('city')->get();

        $user = $request->user();
        $loyaltySetting = $loyaltyService->settings();

        $hadGiftCard = filled(session('gift_card_code'));
        $giftCard = $giftCards->resolveForSession();
        $notices = array_merge($summary['notices'], session('notices', []));

        if ($hadGiftCard && ! $giftCard) {
            $notices[] = 'تم إلغاء بطاقة الهدايا المطبقة لأنها لم تعد صالحة للاستخدام.';
        }

        $loyalty = [
            'enabled' => $loyaltySetting->enabled(),
            'balance' => $loyaltyService->balance($user),
            'earn_rate' => (float) $loyaltySetting->earn_rate,
            'point_value' => (float) $loyaltySetting->point_value,
            'min_redeem_points' => (int) $loyaltySetting->min_redeem_points,
            'max_redeem_percent' => (int) $loyaltySetting->max_redeem_percent,
            'max_points' => $loyaltyService->maxRedeemablePoints($user, (float) $summary['total'], $loyaltySetting),
        ];

        return view('checkout.index', [
            'cart' => $summary['cart'],
            'notices' => $notices,
            'total' => $summary['subtotal'],
            'discount' => $summary['discount'],
            'couponCode' => $summary['couponCode'],
            'couponFreeShipping' => $summary['couponFreeShipping'],
            'finalTotal' => $summary['total'],
            'shippingZones' => $shippingZones,
            'loyalty' => $loyalty,
            'giftCard' => $giftCard,
            'addresses' => $request->user()->addresses()
                ->with('shippingZone')
                ->orderByDesc('is_default')
                ->orderBy('id')
                ->get(),
        ]);
    }

    public function store(Request $request, CartService $cartService, StoreMailer $mailer, WhatsAppNotifier $whatsapp, LoyaltyService $loyalty, ReferralService $referrals, GiftCardService $giftCards, CouponService $coupons)
    {
        $usingSavedAddress = $request->filled('address_id');

        $rules = [
            'address_id' => 'nullable|integer',
            'save_address' => 'nullable|boolean',
            'label' => 'nullable|string|max:50',
            'whatsapp_opt_in' => 'nullable|boolean',
        ];

        if (! $usingSavedAddress) {
            $rules += [
                'name' => 'required|string|max:255',
                'phone' => 'required|string|max:20',
                'shipping_zone_id' => 'required|exists:shipping_zones,id',
                'address' => 'required|string|max:1000',
            ];
        }

        $rules['points_to_redeem'] = 'nullable|integer|min:0';
        $rules['gift_card_code'] = 'nullable|string|max:32';

        $request->validate($rules, [
            'points_to_redeem.integer' => 'عدد النقاط المستخدمة يجب أن يكون رقماً صحيحاً.',
            'points_to_redeem.min' => 'عدد النقاط المستخدمة لا يمكن أن يكون سالباً.',
        ], [
            'name' => 'الاسم الكامل',
            'phone' => 'رقم الهاتف',
            'shipping_zone_id' => 'المحافظة',
            'address' => 'العنوان بالتفصيل',
            'label' => 'اسم العنوان',
            'points_to_redeem' => 'النقاط المستخدمة',
        ]);

        if ($usingSavedAddress) {
            $address = $request->user()->addresses()
                ->with('shippingZone')
                ->find($request->integer('address_id'));

            if (! $address) {
                throw ValidationException::withMessages([
                    'address_id' => 'العنوان المحدد غير موجود في دفتر عناوينك.',
                ]);
            }

            $zone = $address->shippingZone;

            if (! $zone || ! $zone->is_active) {
                throw ValidationException::withMessages([
                    'address_id' => 'محافظة هذا العنوان غير متاحة للتوصيل حالياً. اختر عنواناً آخر أو أدخل عنواناً جديداً.',
                ]);
            }

            $shippingAddress = [
                'name' => $address->recipient_name,
                'phone' => $address->phone,
                'city' => $address->city ?: $zone->city,
                'address' => $address->address,
                'label' => $address->label,
            ];
        } else {
            $zone = ShippingZone::where('id', $request->shipping_zone_id)
                ->where('is_active', true)
                ->firstOrFail();

            $shippingAddress = [
                'name' => $request->name,
                'phone' => $request->phone,
                'city' => $zone->city,
                'address' => $request->address,
            ];
        }

        $shouldSaveAddress = ! $usingSavedAddress && $request->boolean('save_address');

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
        $whatsappOptIn = $request->boolean('whatsapp_opt_in');

        $giftCardInput = $request->filled('gift_card_code')
            ? $request->input('gift_card_code')
            : session('gift_card_code');
        $giftCardCode = GiftCard::normalizeCode(is_string($giftCardInput) ? $giftCardInput : null);

        try {
            $order = DB::transaction(function () use ($request, $summary, $zone, $shippingCost, $shippingAddress, $shouldSaveAddress, $whatsappOptIn, $loyalty, $giftCards, $giftCardCode, $coupons) {
                $user = User::whereKey(Auth::id())->lockForUpdate()->firstOrFail();

                $cartItems = $summary['cart'];
                $productIds = collect($cartItems)->pluck('product_id')->unique()->all();

                $products = Product::whereIn('id', $productIds)
                    ->lockForUpdate()
                    ->get()
                    ->keyBy('id');

                $variantIds = collect($cartItems)->pluck('variant_id')->filter()->unique()->all();
                $variants = ProductVariant::whereIn('id', $variantIds)
                    ->lockForUpdate()
                    ->get()
                    ->keyBy('id');

                $freshSubtotal = 0.0;

                foreach ($cartItems as $key => $details) {
                    $product = $products->get((int) $details['product_id']);
                    $variant = ! empty($details['variant_id'])
                        ? $variants->get((int) $details['variant_id'])
                        : null;

                    if (! $product) {
                        throw new RuntimeException("المنتج «{$details['name']}» لم يعد متوفراً.");
                    }

                    if (! empty($details['variant_id']) && ! $variant) {
                        throw new RuntimeException("الخيار المحدد من «{$details['name']}» لم يعد متوفراً.");
                    }

                    $stock = $variant ? (int) $variant->stock : (int) $product->stock;

                    if ($stock < $details['quantity']) {
                        throw new RuntimeException("الكمية المطلوبة من «{$details['name']}» لم تعد متوفرة.");
                    }

                    $details['price'] = (float) $product->final_price;
                    $details['category_id'] = $product->category_id;
                    $cartItems[$key] = $details;
                    $freshSubtotal += $details['price'] * $details['quantity'];
                }

                $freshSubtotal = round($freshSubtotal, 2);
                $freshDiscount = 0.0;
                $coupon = null;
                $couponFreeShipping = false;

                if ($summary['couponCode']) {
                    $coupon = Coupon::where('code', $summary['couponCode'])->lockForUpdate()->first();

                    if (! $coupon) {
                        throw new RuntimeException('عذراً، كود الخصم لم يعد صالحاً للاستخدام.');
                    }

                    $couponResult = $coupons->calculate($coupon, $cartItems, $freshSubtotal, (int) $user->id);

                    if ($couponResult['error']) {
                        throw new RuntimeException('عذراً، ' . $couponResult['error']);
                    }

                    $freshDiscount = $couponResult['discount'];
                    $couponFreeShipping = $couponResult['free_shipping'];
                }

                $effectiveShippingCost = $couponFreeShipping ? 0.0 : $shippingCost;

                $payableBeforePoints = round(max(0, $freshSubtotal - $freshDiscount), 2);
                $requestedPoints = max(0, (int) $request->input('points_to_redeem', 0));
                $pointsDiscount = 0.0;
                $loyaltySetting = $loyalty->settings();

                if ($requestedPoints > 0) {
                    $pointValue = (float) $loyaltySetting->point_value;

                    if (! $loyaltySetting->enabled()) {
                        throw ValidationException::withMessages([
                            'points_to_redeem' => 'نظام نقاط الولاء غير مفعّل حالياً.',
                        ]);
                    }

                    if ($pointValue <= 0) {
                        throw ValidationException::withMessages([
                            'points_to_redeem' => 'إعدادات النقاط غير صالحة حالياً، يرجى المحاولة لاحقاً.',
                        ]);
                    }

                    $minRedeem = max(1, (int) $loyaltySetting->min_redeem_points);

                    if ($requestedPoints < $minRedeem) {
                        throw ValidationException::withMessages([
                            'points_to_redeem' => 'الحد الأدنى لاستخدام النقاط هو '.number_format($minRedeem).' نقطة.',
                        ]);
                    }

                    $currentBalance = max(0, (int) $user->loyalty_points);

                    if ($requestedPoints > $currentBalance) {
                        throw ValidationException::withMessages([
                            'points_to_redeem' => 'رصيدك الحالي '.number_format($currentBalance).' نقطة لا يكفي لاستخدام '.number_format($requestedPoints).' نقطة.',
                        ]);
                    }

                    $maxByPercent = (int) floor(
                        ($payableBeforePoints * ((int) $loyaltySetting->max_redeem_percent) / 100) / $pointValue
                    );

                    if ($requestedPoints > $maxByPercent) {
                        throw ValidationException::withMessages([
                            'points_to_redeem' => 'يمكنك استخدام '.number_format(max(0, $maxByPercent)).' نقطة كحد أقصى في هذا الطلب (بما لا يتجاوز '.(int) $loyaltySetting->max_redeem_percent.'% من قيمته).',
                        ]);
                    }

                    $pointsDiscount = min($loyalty->valueOf($requestedPoints, $loyaltySetting), $payableBeforePoints);
                }

                $earnedPoints = $loyalty->earnedFor(max(0, round($payableBeforePoints - $pointsDiscount, 2)), $loyaltySetting);
                $grandTotal = round(max(0, $payableBeforePoints - $pointsDiscount) + $effectiveShippingCost, 2);

                $giftCard = null;
                $giftCardDiscount = 0.0;

                if ($giftCardCode !== '') {
                    $giftCard = GiftCard::where('code', $giftCardCode)->lockForUpdate()->first();

                    if (! $giftCard) {
                        throw ValidationException::withMessages([
                            'gift_card_code' => 'كود بطاقة الهدايا غير صحيح.',
                        ]);
                    }

                    if ($giftCard->status === GiftCard::STATUS_DISABLED) {
                        throw ValidationException::withMessages([
                            'gift_card_code' => 'بطاقة الهدايا هذه معطّلة حالياً.',
                        ]);
                    }

                    if ($giftCard->isExpired()) {
                        throw ValidationException::withMessages([
                            'gift_card_code' => 'بطاقة الهدايا هذه منتهية الصلاحية.',
                        ]);
                    }

                    if ($giftCard->status === GiftCard::STATUS_USED || (float) $giftCard->balance <= 0.009) {
                        throw ValidationException::withMessages([
                            'gift_card_code' => 'رصيد بطاقة الهدايا هذه صفر.',
                        ]);
                    }

                    $giftCardDiscount = round(min((float) $giftCard->balance, $grandTotal), 2);

                    if ($giftCardDiscount <= 0) {
                        throw ValidationException::withMessages([
                            'gift_card_code' => 'لا يمكن استخدام بطاقة الهدايا مع طلب بهذه القيمة.',
                        ]);
                    }

                    $grandTotal = round(max(0, $grandTotal - $giftCardDiscount), 2);
                }

                $order = Order::create([
                    'user_id' => $user->id,
                    'order_number' => 'ORD-'.now()->format('ymd').'-'.strtoupper(Str::random(6)),
                    'total' => $grandTotal,
                    'shipping_cost' => $shippingCost,
                    'status' => 'pending',
                    'shipping_address' => $shippingAddress,
                    'payment_method' => 'Cash on Delivery',
                    'coupon_id' => $coupon?->id,
                    'coupon_code' => $summary['couponCode'],
                    'coupon_discount' => $coupon ? $freshDiscount : null,
                    'coupon_free_shipping' => $couponFreeShipping,
                    'gift_card_id' => $giftCard?->id,
                    'gift_card_code' => $giftCard?->code,
                    'gift_card_discount' => $giftCardDiscount,
                    'whatsapp_opt_in' => $whatsappOptIn,
                    'points_earned' => $earnedPoints,
                    'points_redeemed' => $requestedPoints,
                    'points_discount' => $pointsDiscount,
                ]);

                if ($coupon) {
                    $coupons->recordUsage(
                        $coupon,
                        $order,
                        (int) $user->id,
                        $freshDiscount,
                        $couponFreeShipping,
                        $couponFreeShipping ? $shippingCost : 0.0
                    );
                }

                $order->recordStatusEvent('pending', 'تم استلام الطلب');

                if ($shouldSaveAddress) {
                    $owner = Auth::user();

                    if ($owner->addresses()->count() < 10) {
                        $owner->addresses()->create([
                            'label' => filled($request->label) ? trim($request->label) : null,
                            'recipient_name' => $request->name,
                            'phone' => $request->phone,
                            'shipping_zone_id' => $zone->id,
                            'city' => $zone->city,
                            'address' => $request->address,
                            'is_default' => ! $owner->addresses()->exists(),
                        ]);
                    }
                }

                foreach ($cartItems as $key => $details) {
                    $product = $products->get((int) $details['product_id']);
                    $variant = ! empty($details['variant_id'])
                        ? $variants->get((int) $details['variant_id'])
                        : null;

                    OrderItem::create([
                        'order_id' => $order->id,
                        'product_id' => $product->id,
                        'variant_id' => $variant?->id,
                        'variant_label' => $variant?->label,
                        'quantity' => $details['quantity'],
                        'price' => $details['price'],
                    ]);

                    if ($variant) {
                        $variant->decrement('stock', $details['quantity']);
                    }

                    if ($product->stock >= $details['quantity']) {
                        $product->decrement('stock', $details['quantity']);
                    } elseif (! $variant) {
                        $product->update(['stock' => 0]);
                    }
                }

                $loyalty->awardOrder($order, $user, 0, $requestedPoints, $user->id);

                if ($giftCard && $giftCardDiscount > 0) {
                    $giftCards->redeem(
                        $giftCard,
                        $giftCardDiscount,
                        $order,
                        $user->id,
                        'استبدال بطاقة الهدايا في الطلب '.$order->order_number
                    );
                }

                return $order;
            });
        } catch (ValidationException $e) {
            throw $e;
        } catch (RuntimeException $e) {
            return redirect()->route('cart.index')->with('error', $e->getMessage());
        } catch (\Throwable $e) {
            Log::error('Checkout failed: '.$e->getMessage(), ['exception' => $e]);

            return back()->withInput()->with('error', 'حدث خطأ أثناء إتمام الطلب. يرجى المحاولة مرة أخرى.');
        }

        session()->forget(['cart', 'coupon', 'gift_card_code']);

        $mailer->orderPlaced($order);

        // إشعارات واتساب تُرسل بعد نجاح المعاملة فقط، ولا تُفشل الطلب عند أي خطأ.
        $whatsapp->orderPlaced($order);
        $whatsapp->adminNewOrder($order);
        $whatsapp->lowStockForOrder($order);

        return redirect()->route('checkout.success', $order->id);
    }

    public function success($orderId)
    {
        $query = Order::with('items.product', 'giftCard');

        if (Auth::user()->role !== 'admin') {
            $query->where('user_id', Auth::id());
        }

        $order = $query->findOrFail($orderId);

        return view('checkout.success', compact('order'));
    }
}
