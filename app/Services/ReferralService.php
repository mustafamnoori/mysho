<?php

namespace App\Services;

use App\Models\Order;
use App\Models\Referral;
use App\Models\ReferralSetting;
use App\Models\User;
use Illuminate\Support\Str;

/**
 * برنامج الإحالة:
 * - لكل عميل رابط خاص يحتوي كوده المميز.
 * - عند تسجيل عميل جديد عبر الرابط يُربط بصاحب الدعوة (دون منح مكافأة بعد).
 * - عند أول طلب للعميل المدعو يحصل الطرفان على نقاط ولاء.
 * - إلغاء ذلك الطلب يسحب المكافأة من الطرفين، وإعادة تفعيله تعيدها.
 */
class ReferralService
{
    public const CODE_LENGTH = 8;

    public function __construct(private LoyaltyService $loyalty) {}

    public function settings(): ReferralSetting
    {
        return ReferralSetting::current();
    }

    public function enabled(): bool
    {
        return $this->settings()->enabled();
    }

    public function codeFor(User $user): string
    {
        $code = strtoupper(trim((string) $user->referral_code));

        if ($code !== '') {
            return $code;
        }

        $code = User::generateReferralCode();
        $user->forceFill(['referral_code' => $code])->save();

        return $code;
    }

    public function linkFor(User $user): string
    {
        return route('referrals.join', ['code' => $this->codeFor($user)]);
    }

    public function findByCode(?string $code): ?User
    {
        $code = strtoupper(trim((string) $code));

        if ($code === '') {
            return null;
        }

        return User::where('referral_code', $code)->first();
    }

    /**
     * ربط عميل جديد بصاحب رابط الإحالة دون منح المكافأة (تُمنح عند أول طلب).
     */
    public function attach(User $referred, ?string $code): ?Referral
    {
        $referrer = $this->findByCode($code);

        if (! $referrer || (int) $referrer->id === (int) $referred->id) {
            return null;
        }

        if (Referral::where('referred_id', $referred->id)->exists()) {
            return null;
        }

        $referred->forceFill(['referred_by' => $referrer->id])->save();

        return Referral::create([
            'referrer_id' => $referrer->id,
            'referred_id' => $referred->id,
            'referral_code' => $referrer->referral_code,
            'status' => Referral::STATUS_PENDING,
        ]);
    }

    /**
     * منح مكافأة الإحالة للطرفين عند أول طلب للعميل المدعو.
     * تُستدعى داخل معاملة إنشاء الطلب بعد قفل صف المستخدم.
     */
    public function rewardForOrder(Order $order, ?int $createdBy = null): ?Referral
    {
        if (! $order->user_id) {
            return null;
        }

        $settings = $this->settings();

        if (! $settings->enabled()) {
            return null;
        }

        $referral = Referral::where('referred_id', $order->user_id)
            ->lockForUpdate()
            ->first();

        if (! $referral) {
            return null;
        }

        if (! in_array($referral->status, [Referral::STATUS_PENDING, Referral::STATUS_REVERSED], true)) {
            return null;
        }

        $referrerPoints = max(0, (int) $settings->referrer_points);
        $referredPoints = max(0, (int) $settings->referred_points);

        if ($referrerPoints === 0 && $referredPoints === 0) {
            return null;
        }

        $referrer = User::whereKey($referral->referrer_id)->lockForUpdate()->first();
        $referred = User::whereKey($referral->referred_id)->lockForUpdate()->first();

        if (! $referrer || ! $referred || (int) $referrer->id === (int) $referred->id) {
            return null;
        }

        if ($referrerPoints > 0) {
            $this->loyalty->addPoints(
                $referrer,
                $referrerPoints,
                'referral',
                $order,
                "مكافأة إحالة: أول طلب للعميل {$referred->name}",
                $createdBy,
            );
        }

        if ($referredPoints > 0) {
            $this->loyalty->addPoints(
                $referred,
                $referredPoints,
                'referral',
                $order,
                "مكافأة إحالة: انضممت عبر رابط {$referrer->name}",
                $createdBy,
            );
        }

        $referral->forceFill([
            'status' => Referral::STATUS_REWARDED,
            'order_id' => $order->id,
            'referrer_points' => $referrerPoints,
            'referred_points' => $referredPoints,
            'rewarded_at' => now(),
            'reversed_at' => null,
        ])->save();

        return $referral;
    }

    /**
     * إلغاء الطلب الذي منح مكافأة الإحالة: سحب المكافأة من الطرفين.
     */
    public function reverseForOrder(Order $order, ?int $createdBy = null): ?Referral
    {
        $referral = Referral::where('order_id', $order->id)
            ->where('status', Referral::STATUS_REWARDED)
            ->lockForUpdate()
            ->first();

        if (! $referral) {
            return null;
        }

        $referrer = User::whereKey($referral->referrer_id)->lockForUpdate()->first();
        $referred = User::whereKey($referral->referred_id)->lockForUpdate()->first();

        if ($referrer && $referral->referrer_points > 0) {
            $this->loyalty->addPoints(
                $referrer,
                -(int) $referral->referrer_points,
                'referral',
                $order,
                "عكس مكافأة الإحالة: إلغاء الطلب {$order->order_number}",
                $createdBy,
            );
        }

        if ($referred && $referral->referred_points > 0) {
            $this->loyalty->addPoints(
                $referred,
                -(int) $referral->referred_points,
                'referral',
                $order,
                "عكس مكافأة الإحالة: إلغاء الطلب {$order->order_number}",
                $createdBy,
            );
        }

        $referral->forceFill([
            'status' => Referral::STATUS_REVERSED,
            'reversed_at' => now(),
        ])->save();

        return $referral;
    }

    /**
     * إعادة تفعيل الطلب الملغي: إعادة مكافأة الإحالة للطرفين.
     */
    public function restoreForOrder(Order $order, ?int $createdBy = null): ?Referral
    {
        $referral = Referral::where('order_id', $order->id)
            ->where('status', Referral::STATUS_REVERSED)
            ->lockForUpdate()
            ->first();

        if (! $referral) {
            return null;
        }

        $referrer = User::whereKey($referral->referrer_id)->lockForUpdate()->first();
        $referred = User::whereKey($referral->referred_id)->lockForUpdate()->first();

        if ($referrer && $referral->referrer_points > 0) {
            $this->loyalty->addPoints(
                $referrer,
                (int) $referral->referrer_points,
                'referral',
                $order,
                "إعادة مكافأة الإحالة: إعادة تفعيل الطلب {$order->order_number}",
                $createdBy,
            );
        }

        if ($referred && $referral->referred_points > 0) {
            $this->loyalty->addPoints(
                $referred,
                (int) $referral->referred_points,
                'referral',
                $order,
                "إعادة مكافأة الإحالة: إعادة تفعيل الطلب {$order->order_number}",
                $createdBy,
            );
        }

        $referral->forceFill([
            'status' => Referral::STATUS_REWARDED,
            'rewarded_at' => now(),
            'reversed_at' => null,
        ])->save();

        return $referral;
    }
}
