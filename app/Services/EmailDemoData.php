<?php

namespace App\Services;

use App\Mail\ContactMessageMail;
use App\Mail\GiftCardMail;
use App\Mail\OrderPlacedMail;
use App\Mail\OrderStatusChangedMail;
use App\Mail\PasswordResetMail;
use App\Mail\WelcomeMail;
use App\Models\ContactMessage;
use App\Models\EmailTemplate;
use App\Models\GiftCard;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\User;
use Illuminate\Mail\Mailable;

/**
 * بيانات وهمية لمعاينة قوالب البريد وإرسال نسخة تجريبية دون لمس بيانات حقيقية.
 */
class EmailDemoData
{
    public static function user(): User
    {
        $user = new User(['name' => 'عميل تجريبي', 'email' => 'demo@example.com']);
        $user->id = 1;

        return $user;
    }

    public static function order(string $status = 'pending'): Order
    {
        $product = new Product(['name' => 'حقيبة جلدية أنيقة']);
        $product->id = 1;

        $item = new OrderItem([
            'quantity' => 2,
            'price' => 2750,
            'variant_label' => 'M / أحمر',
        ]);
        $item->setRelation('product', $product);

        $order = new Order([
            'order_number' => 'ORD-DEMO-1001',
            'total' => 10500,
            'shipping_cost' => 5000,
            'status' => $status,
            'shipping_address' => [
                'name' => 'عميل تجريبي',
                'phone' => '07701234567',
                'city' => 'بغداد',
                'address' => 'شارع الرشيد، بناية 12',
            ],
            'payment_method' => 'الدفع عند الاستلام',
            'coupon_code' => null,
        ]);
        $order->id = 1001;
        $order->created_at = now()->subHours(3);
        $order->updated_at = now();
        $order->setRelation('items', collect([$item]));
        $order->setRelation('user', static::user());

        return $order;
    }

    public static function giftCard(): GiftCard
    {
        $card = new GiftCard([
            'code' => 'GC-DEMO-7K9M-2XQ4',
            'initial_balance' => 50000,
            'balance' => 50000,
            'status' => GiftCard::STATUS_ACTIVE,
            'recipient_name' => 'عميل تجريبي',
            'recipient_email' => 'demo@example.com',
            'sender_name' => 'صديق تجريبي',
            'message' => 'كل عام وأنت بخير! أتمنى أن تنال إعجابك هذه الهدية.',
            'expires_at' => now()->addYear(),
        ]);
        $card->id = 2001;
        $card->created_at = now()->subHour();
        $card->updated_at = now();

        return $card;
    }

    public static function contactMessage(): ContactMessage
    {
        $message = new ContactMessage([
            'name' => 'عميل تجريبي',
            'email' => 'demo@example.com',
            'phone' => '07701234567',
            'subject' => 'استفسار عن طلب',
            'message' => 'مرحباً، أريد الاستفسار عن حالة طلبي الأخير وموعد توصيله.',
            'is_read' => false,
        ]);
        $message->id = 3001;
        $message->created_at = now()->subMinutes(20);
        $message->updated_at = now();

        return $message;
    }

    public static function mailable(string $key): ?Mailable
    {
        if (! isset(EmailTemplate::definitions()[$key])) {
            return null;
        }

        if ($key === 'welcome') {
            return new WelcomeMail(static::user());
        }

        if ($key === 'contact_message') {
            return new ContactMessageMail(static::contactMessage());
        }

        if ($key === 'gift_card') {
            return new GiftCardMail(static::giftCard());
        }

        if ($key === 'order_placed') {
            return new OrderPlacedMail(static::order());
        }

        if ($key === 'password_reset') {
            $user = static::user();
            $url = url(route('password.reset', [
                'token' => 'demo-reset-token',
                'email' => $user->email,
            ], false));

            return new PasswordResetMail($user, $url, 60);
        }

        $status = array_search($key, EmailTemplate::STATUS_KEYS, true);

        if ($status !== false) {
            $oldStatus = $status === 'pending' ? 'paid' : 'pending';

            return new OrderStatusChangedMail(
                static::order($status),
                $oldStatus,
                'ملاحظة تجريبية: سيصلك المندوب غداً بين الساعة 10 صباحاً و2 ظهراً.',
            );
        }

        return null;
    }
}
