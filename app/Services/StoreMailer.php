<?php

namespace App\Services;

use App\Mail\GiftCardMail;
use App\Mail\OrderPlacedMail;
use App\Mail\OrderStatusChangedMail;
use App\Mail\WelcomeMail;
use App\Models\EmailTemplate;
use App\Models\GiftCard;
use App\Models\Order;
use App\Models\User;
use Illuminate\Mail\Mailable;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * نقطة إرسال البريد الوحيدة في المتجر.
 * أي فشل في البريد يُسجَّل في اللوج ولا يُفشل عملية الشراء أو التسجيل.
 */
class StoreMailer
{
    public function welcome(User $user): void
    {
        if (EmailTemplate::for('welcome')?->is_enabled === false) {
            return;
        }

        $this->send($user->email, new WelcomeMail($user), 'welcome', ['user_id' => $user->id]);
    }

    public function orderPlaced(Order $order): void
    {
        if (EmailTemplate::for('order_placed')?->is_enabled === false) {
            return;
        }

        $this->send(
            $order->user?->email,
            new OrderPlacedMail($order),
            'order-placed',
            ['order_id' => $order->id],
        );
    }

    public function giftCard(GiftCard $giftCard): void
    {
        if (EmailTemplate::for('gift_card')?->is_enabled === false) {
            return;
        }

        $this->send(
            $giftCard->recipient_email,
            new GiftCardMail($giftCard),
            'gift-card',
            ['gift_card_id' => $giftCard->id],
        );
    }

    public function orderStatusChanged(Order $order, string $oldStatus, ?string $note = null): void
    {
        if (EmailTemplate::forStatus($order->status)?->is_enabled === false) {
            return;
        }

        $this->send(
            $order->user?->email,
            new OrderStatusChangedMail($order, $oldStatus, $note),
            'order-status',
            ['order_id' => $order->id, 'status' => $order->status],
        );
    }

    /**
     * @param  array<string, mixed>  $context
     */
    private function send(?string $email, Mailable $mail, string $type, array $context = []): void
    {
        if (! $email) {
            return;
        }

        try {
            Mail::to($email)->send($mail);
        } catch (Throwable $e) {
            Log::warning('تعذّر إرسال بريد ' . $type . ': ' . $e->getMessage(), $context + ['email' => $email]);
        }
    }
}
