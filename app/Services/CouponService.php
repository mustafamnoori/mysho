<?php

namespace App\Services;

use App\Models\Category;
use App\Models\Coupon;
use App\Models\CouponUsage;
use App\Models\Order;
use RuntimeException;

/**
 * منطق الكوبونات المتقدمة في مكان واحد:
 * التحقق من الصلاحية والنطاق وحدود الاستخدام، حساب الخصم، وتسجيل الاستخدامات.
 */
class CouponService
{
    public static function normalizeCode(?string $code): string
    {
        return strtoupper(trim((string) $code));
    }

    /**
     * التحقق من الكوبون وحساب الخصم المناسب للسلة.
     *
     * @param  array<string|int, array{product_id: int|string, category_id?: int|null, price: float|int|string, quantity: int|string}>  $cart
     * @return array{discount: float, free_shipping: bool, eligible_subtotal: float, error: ?string}
     */
    public function calculate(Coupon $coupon, array $cart, float $subtotal, ?int $userId = null, ?int $ignoreOrderId = null): array
    {
        $empty = [
            'discount' => 0.0,
            'free_shipping' => false,
            'eligible_subtotal' => 0.0,
            'error' => null,
        ];

        if (! $coupon->isActive()) {
            return array_merge($empty, ['error' => 'هذا الكوبون غير مفعّل حالياً.']);
        }

        if (! $coupon->hasStarted()) {
            return array_merge($empty, ['error' => 'هذا الكوبون لم يبدأ سريانه بعد.']);
        }

        if ($coupon->isExpired()) {
            return array_merge($empty, ['error' => 'هذا الكوبون منتهي الصلاحية.']);
        }

        if ($coupon->isExhausted()) {
            return array_merge($empty, ['error' => 'تم استخدام هذا الكوبون بالحد الأقصى المسموح.']);
        }

        $needsCustomer = ($coupon->max_uses_per_user && (int) $coupon->max_uses_per_user > 0)
            || $coupon->first_order_only;

        if ($needsCustomer && ! $userId) {
            return array_merge($empty, ['error' => 'هذا الكوبون متاح للعملاء المسجلين فقط.']);
        }

        if ($userId) {
            if ($coupon->max_uses_per_user && (int) $coupon->max_uses_per_user > 0) {
                $usedByUser = CouponUsage::where('coupon_id', $coupon->id)
                    ->where('user_id', $userId)
                    ->when($ignoreOrderId, fn ($query) => $query->where('order_id', '!=', $ignoreOrderId))
                    ->count();

                if ($usedByUser >= (int) $coupon->max_uses_per_user) {
                    return array_merge($empty, ['error' => 'لقد وصلت إلى الحد الأقصى لاستخدام هذا الكوبون.']);
                }
            }

            if ($coupon->first_order_only) {
                $hasPreviousOrders = Order::where('user_id', $userId)
                    ->where('status', '!=', 'cancelled')
                    ->when($ignoreOrderId, fn ($query) => $query->whereKeyNot($ignoreOrderId))
                    ->exists();

                if ($hasPreviousOrders) {
                    return array_merge($empty, ['error' => 'هذا الكوبون مخصص للطلب الأول فقط.']);
                }
            }
        }

        $eligibleSubtotal = $coupon->discount_type === Coupon::TYPE_FREE_SHIPPING
            ? round($subtotal, 2)
            : $this->eligibleSubtotal($coupon, $cart);

        if ($coupon->apply_to !== Coupon::SCOPE_ALL && $coupon->discount_type !== Coupon::TYPE_FREE_SHIPPING && $eligibleSubtotal <= 0) {
            return array_merge($empty, ['error' => 'لا يحتوي طلبك على منتجات مؤهلة لهذا الكوبون.']);
        }

        $minOrder = (float) ($coupon->min_order ?? 0);

        if ($minOrder > 0 && round($eligibleSubtotal, 2) + 0.0001 < $minOrder) {
            if ($coupon->apply_to !== Coupon::SCOPE_ALL && $coupon->discount_type !== Coupon::TYPE_FREE_SHIPPING) {
                $message = 'الحد الأدنى لقيمة المنتجات المؤهلة لهذا الكوبون هو ' . number_format($minOrder, 0) . ' د.ع.';
            } else {
                $message = 'الحد الأدنى للطلب لاستخدام هذا الكوبون هو ' . number_format($minOrder, 0) . ' د.ع.';
            }

            return array_merge($empty, ['error' => $message, 'eligible_subtotal' => $eligibleSubtotal]);
        }

        if ($coupon->discount_type === Coupon::TYPE_FREE_SHIPPING) {
            return [
                'discount' => 0.0,
                'free_shipping' => true,
                'eligible_subtotal' => $eligibleSubtotal,
                'error' => null,
            ];
        }

        if ($coupon->discount_type === Coupon::TYPE_PERCENT) {
            $discount = round(($eligibleSubtotal * (float) $coupon->value) / 100, 2);

            if ($coupon->max_discount && (float) $coupon->max_discount > 0) {
                $discount = min($discount, (float) $coupon->max_discount);
            }
        } else {
            $discount = (float) $coupon->value;
        }

        $discount = round(min($discount, $eligibleSubtotal, $subtotal), 2);

        if ($discount <= 0) {
            return array_merge($empty, ['error' => 'قيمة الخصم غير صالحة لهذا الطلب.', 'eligible_subtotal' => $eligibleSubtotal]);
        }

        return [
            'discount' => max(0.0, $discount),
            'free_shipping' => false,
            'eligible_subtotal' => $eligibleSubtotal,
            'error' => null,
        ];
    }

    /**
     * المجموع الفرعي للمنتجات المؤهلة حسب نطاق الكوبون (منتج/تصنيف مع التصنيفات الفرعية).
     *
     * @param  array<string|int, array{product_id: int|string, category_id?: int|null, price: float|int|string, quantity: int|string}>  $cart
     */
    private function eligibleSubtotal(Coupon $coupon, array $cart): float
    {
        if ($coupon->apply_to === Coupon::SCOPE_ALL) {
            $sum = 0.0;

            foreach ($cart as $item) {
                $sum += (float) $item['price'] * (int) $item['quantity'];
            }

            return round($sum, 2);
        }

        $allowedProductIds = [];
        $allowedCategoryIds = [];

        if ($coupon->apply_to === Coupon::SCOPE_PRODUCTS) {
            $allowedProductIds = $coupon->products()->pluck('products.id')->map(fn ($id) => (int) $id)->all();
        } elseif ($coupon->apply_to === Coupon::SCOPE_CATEGORIES) {
            $selected = $coupon->categories()->pluck('categories.id')->map(fn ($id) => (int) $id)->all();

            if ($selected === []) {
                return 0.0;
            }

            $parents = Category::query()->pluck('parent_id', 'id')->all();
            $allowed = array_fill_keys($selected, true);

            // إضافة كل التصنيفات الفرعية للتصنيفات المختارة.
            do {
                $changed = false;

                foreach ($parents as $categoryId => $parentId) {
                    if ($parentId && isset($allowed[(int) $parentId]) && ! isset($allowed[(int) $categoryId])) {
                        $allowed[(int) $categoryId] = true;
                        $changed = true;
                    }
                }
            } while ($changed);

            $allowedCategoryIds = array_keys($allowed);
        }

        $sum = 0.0;

        foreach ($cart as $item) {
            $productId = (int) ($item['product_id'] ?? 0);
            $categoryId = isset($item['category_id']) ? (int) $item['category_id'] : null;

            $eligible = false;

            if ($coupon->apply_to === Coupon::SCOPE_PRODUCTS) {
                $eligible = in_array($productId, $allowedProductIds, true);
            } elseif ($coupon->apply_to === Coupon::SCOPE_CATEGORIES && $categoryId) {
                $eligible = in_array($categoryId, $allowedCategoryIds, true);
            }

            if ($eligible) {
                $sum += (float) $item['price'] * (int) $item['quantity'];
            }
        }

        return round($sum, 2);
    }

    public function recordUsage(Coupon $coupon, Order $order, int $userId, float $discount, bool $freeShipping, float $shippingDiscount = 0.0): CouponUsage
    {
        $coupon->increment('used_count');

        return CouponUsage::updateOrCreate(
            ['order_id' => $order->id],
            [
                'coupon_id' => $coupon->id,
                'user_id' => $userId,
                'discount_amount' => $discount,
                'shipping_discount' => $freeShipping ? max(0, $shippingDiscount) : 0,
            ]
        );
    }

    /**
     * إرجاع استخدام الكوبون عند إلغاء الطلب أو حذفه.
     */
    public function releaseUsage(Order $order): void
    {
        $coupon = $this->lockedCouponForOrder($order);
        $usage = CouponUsage::where('order_id', $order->id)->first();

        if (! $coupon) {
            if ($usage) {
                $usage->delete();
            }

            return;
        }

        if ($usage) {
            $usage->delete();

            if ($coupon->used_count > 0) {
                $coupon->decrement('used_count');
            }

            return;
        }

        // طلبات قديمة أُنشئت قبل جدول سجل الاستخدامات.
        if ($order->coupon_code && $coupon->used_count > 0) {
            $coupon->decrement('used_count');
        }
    }

    /**
     * إعادة تفعيل استخدام الكوبون عند استعادة طلب ملغي.
     *
     * @throws RuntimeException
     */
    public function restoreUsage(Order $order): void
    {
        if (! $order->coupon_code && ! $order->coupon_id) {
            return;
        }

        $coupon = $this->lockedCouponForOrder($order);

        if (! $coupon) {
            throw new RuntimeException('لا يمكن إعادة تفعيل الطلب لأن الكوبون المرتبط لم يعد موجوداً.');
        }

        if ($coupon->isExpired()) {
            throw new RuntimeException('لا يمكن إعادة تفعيل الطلب لأن الكوبون المرتبط منتهي الصلاحية.');
        }

        if ($coupon->isExhausted()) {
            throw new RuntimeException('لا يمكن إعادة تفعيل الطلب لأن الكوبون المرتبط استنفد حد الاستخدام.');
        }

        if ($coupon->max_uses_per_user && (int) $coupon->max_uses_per_user > 0 && $order->user_id) {
            $usedByUser = CouponUsage::where('coupon_id', $coupon->id)
                ->where('user_id', $order->user_id)
                ->where('order_id', '!=', $order->id)
                ->count();

            if ($usedByUser >= (int) $coupon->max_uses_per_user) {
                throw new RuntimeException('لا يمكن إعادة تفعيل الطلب لأن العميل وصل إلى الحد الأقصى لاستخدام الكوبون.');
            }
        }

        if ($coupon->first_order_only && $order->user_id) {
            $hasOtherOrders = Order::where('user_id', $order->user_id)
                ->where('status', '!=', 'cancelled')
                ->whereKeyNot($order->id)
                ->exists();

            if ($hasOtherOrders) {
                throw new RuntimeException('لا يمكن إعادة تفعيل الطلب لأن الكوبون مخصص للطلب الأول فقط.');
            }
        }

        if (CouponUsage::where('order_id', $order->id)->exists()) {
            return;
        }

        $coupon->increment('used_count');

        CouponUsage::create([
            'coupon_id' => $coupon->id,
            'user_id' => $order->user_id,
            'order_id' => $order->id,
            'discount_amount' => (float) ($order->coupon_discount ?? 0),
            'shipping_discount' => $order->coupon_free_shipping ? (float) ($order->shipping_cost ?? 0) : 0,
        ]);
    }

    private function lockedCouponForOrder(Order $order): ?Coupon
    {
        $coupon = null;

        if ($order->coupon_id) {
            $coupon = Coupon::whereKey($order->coupon_id)->lockForUpdate()->first();
        }

        if (! $coupon && $order->coupon_code) {
            $coupon = Coupon::where('code', $order->coupon_code)->lockForUpdate()->first();
        }

        return $coupon;
    }
}
