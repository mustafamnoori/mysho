<?php

namespace App\Services;

use App\Models\LoyaltySetting;
use App\Models\LoyaltyTransaction;
use App\Models\Order;
use App\Models\User;

/**
 * نظام النقاط والولاء:
 * - كل طلب مكتمل يمنح نقاطاً على قيمة المنتجات بعد الخصومات (بدون الشحن).
 * - يمكن للعميل استبدال نقاطه كخصم عند إتمام الطلب ضمن حدود الإعدادات.
 * - تُحفظ كل حركة في جدول loyalty_transactions ويُحدَّث رصيد العميل معها.
 */
class LoyaltyService
{
    public function settings(): LoyaltySetting
    {
        return LoyaltySetting::current();
    }

    public function enabled(): bool
    {
        return $this->settings()->enabled();
    }

    public function balance(User $user): int
    {
        return (int) ($user->loyalty_points ?? 0);
    }

    /**
     * النقاط المكتسبة من مبلغ مؤهّل (قيمة المنتجات بعد خصم الكوبون والنقاط).
     */
    public function earnedFor(float $eligibleAmount, ?LoyaltySetting $settings = null): int
    {
        $settings ??= $this->settings();

        if (! $settings->enabled() || $settings->earn_rate <= 0 || $eligibleAmount <= 0) {
            return 0;
        }

        return (int) floor(($eligibleAmount / 1000) * (float) $settings->earn_rate);
    }

    /**
     * القيمة النقدية لعدد من النقاط عند استبدالها.
     */
    public function valueOf(int $points, ?LoyaltySetting $settings = null): float
    {
        $settings ??= $this->settings();

        return round(max(0, $points) * (float) $settings->point_value, 2);
    }

    /**
     * أقصى عدد نقاط يستطيع العميل استخدامه في طلب قيمته (بعد خصم الكوبون).
     */
    public function maxRedeemablePoints(User $user, float $amountAfterCoupon, ?LoyaltySetting $settings = null): int
    {
        $settings ??= $this->settings();

        if (! $settings->enabled() || $amountAfterCoupon <= 0) {
            return 0;
        }

        $pointValue = (float) $settings->point_value;

        if ($pointValue <= 0) {
            return 0;
        }

        $balance = $this->balance($user);
        $minimum = max(1, (int) $settings->min_redeem_points);

        if ($balance < $minimum) {
            return 0;
        }

        $percentCap = (int) floor(
            ($amountAfterCoupon * ((int) $settings->max_redeem_percent) / 100) / $pointValue
        );
        $cap = min($balance, $percentCap);

        return $cap >= $minimum ? $cap : 0;
    }

    /**
     * منح أو خصم نقاط من رصيد المستخدم وتسجيل الحركة.
     * يجب استدعاؤها داخل معاملة قاعدة بيانات مع قفل على صف المستخدم.
     */
    public function addPoints(
        User $user,
        int $delta,
        string $type,
        ?Order $order = null,
        ?string $description = null,
        ?int $createdBy = null,
        bool $allowNegative = false,
    ): ?LoyaltyTransaction {
        if ($delta === 0) {
            return null;
        }

        $newBalance = (int) $user->loyalty_points + $delta;

        if ($newBalance < 0 && ! $allowNegative) {
            throw new \RuntimeException('رصيد نقاط الولاء غير كافٍ لإتمام العملية.');
        }

        $user->loyalty_points = $newBalance;
        $user->save();

        return LoyaltyTransaction::create([
            'user_id' => $user->id,
            'order_id' => $order?->id,
            'type' => $type,
            'points' => $delta,
            'balance_after' => $newBalance,
            'description' => $description,
            'created_by' => $createdBy,
        ]);
    }

    /**
     * تسجيل نقاط الطلب: خصم النقاط المستبدلة ثم إضافة النقاط المكتسبة.
     */
    public function awardOrder(
        Order $order,
        User $user,
        int $earnedPoints,
        int $redeemedPoints,
        ?int $createdBy = null,
    ): void {
        if ($redeemedPoints > 0) {
            $this->addPoints(
                $user,
                -$redeemedPoints,
                'redeem',
                $order,
                "استبدال {$redeemedPoints} نقطة في الطلب {$order->order_number}",
                $createdBy,
            );
        }
    }

    /**
     * منح نقاط الطلب المؤهلة بعد تأكيد الدفع أو التسليم.
     * هذه العملية ذاتية التعريف ولا تمنح المكافأة مرتين.
     */
    public function rewardOrder(Order $order, ?int $createdBy = null): void
    {
        if (! in_array($order->status, ['paid', 'delivered'], true)) {
            return;
        }

        if (! $this->enabled()) {
            return;
        }

        if ($order->loyalty_rewarded_at !== null) {
            return;
        }

        $earned = (int) ($order->points_earned ?? 0);

        if ($earned <= 0) {
            $order->forceFill(['loyalty_rewarded_at' => now()])->save();

            return;
        }

        $user = $this->lockedOrderUser($order);

        if (! $user) {
            return;
        }

        $this->addPoints(
            $user,
            $earned,
            'earn',
            $order,
            "نقاط مكتسبة بعد تأكيد الطلب {$order->order_number}",
            $createdBy,
        );

        $order->forceFill(['loyalty_rewarded_at' => now()])->save();
    }

    /**
     * إلغاء الطلب: إعادة النقاط التي استبدلها العميل وسحب النقاط التي كسبها.
     */
    public function reverseOrder(Order $order, ?int $createdBy = null): void
    {
        $earned = (int) ($order->points_earned ?? 0);
        $redeemed = (int) ($order->points_redeemed ?? 0);

        if ($earned === 0 && $redeemed === 0) {
            return;
        }

        $user = $this->lockedOrderUser($order);

        if (! $user) {
            return;
        }

        if ($redeemed > 0) {
            $this->addPoints(
                $user,
                $redeemed,
                'refund',
                $order,
                "استرداد نقاط الطلب الملغي {$order->order_number}",
                $createdBy,
            );
        }

        if ($earned > 0 && $order->loyalty_rewarded_at !== null) {
            $this->addPoints(
                $user,
                -$earned,
                'reverse',
                $order,
                "سحب نقاط الطلب الملغي {$order->order_number}",
                $createdBy,
                allowNegative: true,
            );
            $order->forceFill(['loyalty_rewarded_at' => null])->save();
        }
    }

    /**
     * إعادة تفعيل طلب ملغي: التراجع عن استرداد النقاط وسحبها وإعادة منح نقاط الطلب.
     */
    public function restoreOrder(Order $order, ?int $createdBy = null): void
    {
        $earned = (int) ($order->points_earned ?? 0);
        $redeemed = (int) ($order->points_redeemed ?? 0);

        if ($earned === 0 && $redeemed === 0) {
            return;
        }

        $user = $this->lockedOrderUser($order);

        if (! $user) {
            return;
        }

        if ($redeemed > 0) {
            $this->addPoints(
                $user,
                -$redeemed,
                'redeem',
                $order,
                "إعادة استبدال {$redeemed} نقطة بعد إعادة تفعيل الطلب {$order->order_number}",
                $createdBy,
            );
        }

    }

    /**
     * تعديل إداري مباشر على نقاط عميل.
     */
    public function adjust(
        User $user,
        int $delta,
        ?string $description = null,
        ?int $createdBy = null,
    ): ?LoyaltyTransaction {
        if ($delta === 0) {
            return null;
        }

        $defaultDescription = $delta > 0
            ? 'منح نقاط يدوي من لوحة التحكم'
            : 'خصم نقاط يدوي من لوحة التحكم';

        return $this->addPoints(
            $user,
            $delta,
            'adjust',
            null,
            filled($description) ? trim((string) $description) : $defaultDescription,
            $createdBy,
        );
    }

    /**
     * صافي النقاط المكتسبة: المنح ناقص المسحوبات (عكس النقاط عند الإلغاء).
     * عند تمرير المستخدم يُحسب له فقط.
     */
    public function totalEarned(?User $user = null): int
    {
        return (int) LoyaltyTransaction::query()
            ->when($user, fn ($q) => $q->where('user_id', $user->id))
            ->whereIn('type', ['earn', 'reverse', 'referral'])
            ->sum('points');
    }

    /**
     * صافي النقاط المستبدلة: الاستبدال ناقص المستردات (استرداد النقاط عند الإلغاء).
     */
    public function totalRedeemed(?User $user = null): int
    {
        $net = (int) LoyaltyTransaction::query()
            ->when($user, fn ($q) => $q->where('user_id', $user->id))
            ->whereIn('type', ['redeem', 'refund'])
            ->sum('points');

        return abs($net);
    }

    private function lockedOrderUser(Order $order): ?User
    {
        if (! $order->user_id) {
            return null;
        }

        return User::whereKey($order->user_id)->lockForUpdate()->first();
    }
}
