<?php

namespace App\Services;

use App\Models\GiftCard;
use App\Models\GiftCardSetting;
use App\Models\GiftCardTransaction;
use App\Models\Order;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use RuntimeException;

/**
 * بطاقات الهدايا:
 * - يشتري العميل رصيداً بكود فريد ويُرسل نسخة للبريد إلى المستلم (أو لنفسه).
 * - يُستبدل الرصيد كخصم عند إتمام الطلب، ويبقى المتبقي في البطاقة.
 * - إلغاء الطلب يعيد الرصيد للبطاقة، وإعادة تفعيله تخصمه مجدداً إن توفر.
 */
class GiftCardService
{
    public function __construct(private LoyaltyService $loyalty) {}

    public function settings(): GiftCardSetting
    {
        return GiftCardSetting::current();
    }

    public function enabled(): bool
    {
        return $this->settings()->enabled();
    }

    /**
     * فئات البطاقات المتاحة للّاستبدال بالنقاط.
     *
     * @return array<int, float>
     */
    public function denominations(): array
    {
        $settings = $this->settings();
        $min = max(1, (float) $settings->min_amount);
        $max = max($min, (float) $settings->max_amount);
        $candidates = [5000, 10000, 25000, 50000, 100000, 250000, 500000];

        $denominations = collect($candidates)
            ->filter(fn (int $amount) => $amount >= $min && $amount <= $max)
            ->prepend($min)
            ->push($max)
            ->filter(fn (float $amount) => $amount >= $min && $amount <= $max)
            ->map(fn (float $amount) => round($amount, 2))
            ->unique()
            ->sort()
            ->values()
            ->all();

        return array_map('floatval', $denominations);
    }

    /**
     * البطاقة المطبقة في جلسة العميل إن كانت لا تزال قابلة للاستخدام.
     */
    public function resolveForSession(): ?GiftCard
    {
        $code = GiftCard::normalizeCode(session('gift_card_code'));

        if ($code === '') {
            return null;
        }

        $card = GiftCard::where('code', $code)->first();

        if (! $card || ! $card->isUsable()) {
            session()->forget('gift_card_code');

            return null;
        }

        return $card;
    }

    /**
     * إصدار بطاقة هدايا جديدة للعميل مع تسجيل حركة الإصدار.
     *
     * @param  array<string, mixed>  $data
     */
    public function issue(User $buyer, array $data): GiftCard
    {
        $rawAmount = $data['amount'] ?? null;

        if (! is_numeric($rawAmount)) {
            throw ValidationException::withMessages([
                'amount' => 'قيمة بطاقة الهدايا يجب أن تكون رقماً صحيحاً.',
            ]);
        }

        $amount = round((float) $rawAmount, 2);
        $settings = $this->settings();

        if (! $settings->enabled()) {
            throw ValidationException::withMessages([
                'amount' => 'نظام بطاقات الهدايا متوقف حالياً، يمكنك المحاولة لاحقاً.',
            ]);
        }

        $min = max(1, (float) $settings->min_amount);
        $max = max($min, (float) $settings->max_amount);

        if ($amount < $min || $amount > $max) {
            throw ValidationException::withMessages([
                'amount' => 'قيمة بطاقة الهدايا يجب أن تكون بين '.number_format($min, 0).' و '.number_format($max, 0).' د.ع.',
            ]);
        }

        if ($amount <= 0) {
            throw ValidationException::withMessages([
                'amount' => 'رصيد بطاقة الهدايا يجب أن يكون أكبر من صفر.',
            ]);
        }

        $loyaltySetting = $this->loyalty->settings();
        $pointValue = (float) $loyaltySetting->point_value;

        if (! $loyaltySetting->enabled()) {
            throw ValidationException::withMessages([
                'amount' => 'نظام نقاط الولاء متوقف حالياً، لا يمكن استبدال بطاقة هدايا بالنقاط.',
            ]);
        }

        if ($pointValue <= 0) {
            throw ValidationException::withMessages([
                'amount' => 'إعدادات تحويل النقاط غير صالحة حالياً.',
            ]);
        }

        $requiredPoints = (int) ceil($amount / $pointValue);
        $isSelf = ($data['send_to'] ?? 'gift') === 'self';
        $buyerId = $buyer->id;
        $expiryDays = max(0, (int) $settings->expiry_days);
        $expiresAt = $expiryDays > 0 ? now()->addDays($expiryDays)->endOfDay() : null;

        return DB::transaction(function () use ($buyerId, $requiredPoints, $isSelf, $data, $amount, $expiresAt) {
            $buyer = User::whereKey($buyerId)->lockForUpdate()->firstOrFail();

            if ((int) $buyer->loyalty_points < $requiredPoints) {
                throw ValidationException::withMessages([
                    'amount' => 'رصيد نقاطك الحالي '.number_format((int) $buyer->loyalty_points).' نقطة لا يكفي لاستبدال هذه البطاقة، وتحتاج إلى '.number_format($requiredPoints).' نقطة.',
                ]);
            }

            $recipientEmail = $isSelf
                ? strtolower(trim((string) $buyer->email))
                : strtolower(trim((string) $data['recipient_email']));

            $recipientName = $isSelf
                ? (string) $buyer->name
                : trim((string) $data['recipient_name']);

            $recipientUser = $isSelf
                ? $buyer
                : User::whereRaw('LOWER(email) = ?', [$recipientEmail])->first();

            $senderName = trim((string) ($data['sender_name'] ?? ''));
            $senderName = $senderName !== '' ? $senderName : (string) $buyer->name;

            $message = trim((string) ($data['message'] ?? ''));
            $message = $message !== '' ? $message : null;

            $card = GiftCard::create([
                'code' => GiftCard::generateCode(),
                'initial_balance' => $amount,
                'balance' => $amount,
                'status' => GiftCard::STATUS_ACTIVE,
                'purchaser_id' => $buyer->id,
                'recipient_user_id' => $recipientUser?->id,
                'recipient_name' => $recipientName,
                'recipient_email' => $recipientEmail,
                'sender_name' => $senderName,
                'message' => $message,
                'expires_at' => $expiresAt,
            ]);

            $this->loyalty->addPoints(
                $buyer,
                -$requiredPoints,
                'gift_card',
                null,
                'استبدال '.number_format($requiredPoints).' نقطة مقابل بطاقة هدايا بقيمة '.number_format($amount, 0).' د.ع',
                $buyer->id,
            );

            $card->transactions()->create([
                'user_id' => $buyer->id,
                'type' => 'purchase',
                'amount' => $amount,
                'balance_after' => $amount,
                'description' => $isSelf
                    ? 'إصدار بطاقة هدايا للاستخدام الشخصي'
                    : 'إصدار بطاقة هدايا وإرسالها إلى '.$recipientName,
                'created_by' => $buyer->id,
            ]);

            return $card;
        });
    }

    /**
     * خصم مبلغ من رصيد بطاقة (يُفترض أن الصف مقفل داخل معاملة).
     * يعيد المبلغ المخصوم فعلياً.
     */
    public function redeem(GiftCard $card, float $amount, ?Order $order = null, ?int $userId = null, ?string $description = null): float
    {
        $available = round((float) $card->balance, 2);
        $used = round(min(max(0.0, $amount), $available), 2);

        if ($used <= 0) {
            return 0.0;
        }

        $newBalance = round(max(0, $available - $used), 2);
        $card->balance = $newBalance;

        if ($newBalance <= 0.009) {
            $card->balance = 0;
            $card->status = GiftCard::STATUS_USED;
            $card->redeemed_at = now();
        }

        $card->save();

        $card->transactions()->create([
            'order_id' => $order?->id,
            'user_id' => $userId,
            'type' => 'redeem',
            'amount' => -1 * $used,
            'balance_after' => (float) $card->balance,
            'description' => $description
                ?: ($order ? 'استبدال بطاقة الهدايا في الطلب '.$order->order_number : 'استبدال بطاقة الهدايا'),
            'created_by' => null,
        ]);

        return $used;
    }

    /**
     * إعادة الرصيد المستخدم في طلب ملغي/محذوف إلى البطاقة (مرة واحدة فقط).
     */
    public function reverseForOrder(Order $order, ?int $actorId = null): void
    {
        if (! $order->gift_card_id || (float) $order->gift_card_discount <= 0) {
            return;
        }

        $card = GiftCard::whereKey($order->gift_card_id)->lockForUpdate()->first();

        if (! $card) {
            Log::warning('Gift card missing while reversing order '.$order->order_number, [
                'order_id' => $order->id,
                'gift_card_id' => $order->gift_card_id,
            ]);

            return;
        }

        $netUsed = $this->netUsedByOrder($card, $order);

        if ($netUsed <= 0) {
            return;
        }

        $room = max(0.0, round((float) $card->initial_balance - (float) $card->balance, 2));
        $refund = round(min($netUsed, $room), 2);

        if ($refund <= 0) {
            return;
        }

        $newBalance = round((float) $card->balance + $refund, 2);
        $card->balance = $newBalance;

        if ($card->status === GiftCard::STATUS_USED && $newBalance > 0) {
            $card->status = GiftCard::STATUS_ACTIVE;
            $card->redeemed_at = null;
        }

        $card->save();

        $card->transactions()->create([
            'order_id' => $order->id,
            'user_id' => $actorId,
            'type' => 'refund',
            'amount' => $refund,
            'balance_after' => $newBalance,
            'description' => 'استرجاع رصيد بطاقة الهدايا بعد إلغاء الطلب '.$order->order_number,
            'created_by' => $actorId,
        ]);
    }

    /**
     * إعادة خصم رصيد البطاقة عند إعادة تفعيل طلب ملغي.
     */
    public function restoreForOrder(Order $order, ?int $actorId = null): void
    {
        if (! $order->gift_card_id || (float) $order->gift_card_discount <= 0) {
            return;
        }

        $card = GiftCard::whereKey($order->gift_card_id)->lockForUpdate()->first();

        if (! $card) {
            throw new RuntimeException('لا يمكن إعادة تفعيل الطلب لأن بطاقة الهدايا المرتبطة لم تعد موجودة.');
        }

        // إذا كان الخصم ما زال مخصوماً فعلاً فلا حاجة لإعادة الخصم.
        if ($this->netUsedByOrder($card, $order) > 0.009) {
            return;
        }

        if ($card->status === GiftCard::STATUS_DISABLED) {
            throw new RuntimeException('لا يمكن إعادة تفعيل الطلب لأن بطاقة الهدايا المرتبطة معطّلة.');
        }

        if ($card->isExpired()) {
            throw new RuntimeException('لا يمكن إعادة تفعيل الطلب لأن بطاقة الهدايا المرتبطة منتهية الصلاحية.');
        }

        $amount = round((float) $order->gift_card_discount, 2);

        if ((float) $card->balance + 0.009 < $amount) {
            throw new RuntimeException('لا يمكن إعادة تفعيل الطلب لأن رصيد بطاقة الهدايا لم يعد كافياً لتغطية الخصم السابق.');
        }

        $newBalance = round(max(0, (float) $card->balance - $amount), 2);
        $card->balance = $newBalance;

        if ($newBalance <= 0.009) {
            $card->balance = 0;
            $card->status = GiftCard::STATUS_USED;
            $card->redeemed_at = now();
        } else {
            $card->status = GiftCard::STATUS_ACTIVE;
            $card->redeemed_at = null;
        }

        $card->save();

        $card->transactions()->create([
            'order_id' => $order->id,
            'user_id' => $actorId,
            'type' => 'redeem',
            'amount' => -1 * $amount,
            'balance_after' => (float) $card->balance,
            'description' => 'إعادة خصم بطاقة الهدايا بعد إعادة تفعيل الطلب '.$order->order_number,
            'created_by' => $actorId,
        ]);
    }

    /**
     * صافي المبلغ المستخدم من البطاقة في هذا الطلب (بعد خصم أي استرجاعات سابقة).
     */
    private function netUsedByOrder(GiftCard $card, Order $order): float
    {
        $sum = (float) GiftCardTransaction::query()
            ->where('gift_card_id', $card->id)
            ->where('order_id', $order->id)
            ->whereIn('type', ['redeem', 'refund'])
            ->sum('amount');

        return round(-1 * $sum, 2);
    }
}
