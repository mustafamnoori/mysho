<?php

namespace App\Http\Controllers;

use App\Models\GiftCard;
use App\Models\GiftCardTransaction;
use App\Services\GiftCardService;
use App\Services\LoyaltyService;
use App\Services\StoreMailer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class GiftCardController extends Controller
{
    public function index(Request $request, GiftCardService $giftCards, LoyaltyService $loyalty)
    {
        $user = $request->user();
        $settings = $giftCards->settings();

        $purchasedCards = GiftCard::with('recipient')
            ->where('purchaser_id', $user->id)
            ->latest('id')
            ->take(50)
            ->get();

        $emailLower = strtolower(trim((string) $user->email));

        $receivedCards = GiftCard::with('purchaser')
            ->where(function ($query) use ($user, $emailLower) {
                $query->where('recipient_user_id', $user->id)
                    ->orWhereRaw('LOWER(recipient_email) = ?', [$emailLower]);
            })
            ->where(function ($query) use ($user) {
                $query->whereNull('purchaser_id')
                    ->orWhere('purchaser_id', '!=', $user->id);
            })
            ->latest('id')
            ->take(50)
            ->get();

        $myCards = GiftCard::query()
            ->where(function ($query) use ($user, $emailLower) {
                $query->where('purchaser_id', $user->id)
                    ->orWhere('recipient_user_id', $user->id)
                    ->orWhereRaw('LOWER(recipient_email) = ?', [$emailLower]);
            })
            ->get();

        $stats = [
            'purchased' => $purchasedCards->count(),
            'received' => $receivedCards->count(),
            'total_cards' => $myCards->count(),
            'available_balance' => round(
                $myCards->filter(fn (GiftCard $card) => $card->isUsable())->sum('balance'),
                2
            ),
        ];

        $loyaltySetting = $loyalty->settings();
        $pointValue = (float) $loyaltySetting->point_value;
        $loyaltyBalance = $loyalty->balance($user);
        $denominations = $giftCards->denominations();

        $transactions = GiftCardTransaction::with(['giftCard', 'order'])
            ->where(function ($query) use ($user, $emailLower) {
                $query->where('user_id', $user->id)
                    ->orWhereHas('giftCard', function ($g) use ($user, $emailLower) {
                        $g->where('purchaser_id', $user->id)
                            ->orWhere('recipient_user_id', $user->id)
                            ->orWhereRaw('LOWER(recipient_email) = ?', [$emailLower]);
                    });
            })
            ->latest('id')
            ->take(20)
            ->get();

        return view('gift-cards.index', compact(
            'settings',
            'purchasedCards',
            'receivedCards',
            'stats',
            'transactions',
            'loyaltySetting',
            'loyaltyBalance',
            'pointValue',
            'denominations',
        ));
    }

    public function store(Request $request, GiftCardService $giftCards, StoreMailer $mailer)
    {
        $settings = $giftCards->settings();

        if (! $settings->enabled()) {
            throw ValidationException::withMessages([
                'amount' => 'نظام بطاقات الهدايا متوقف حالياً، يمكنك المحاولة لاحقاً.',
            ]);
        }

        $denominations = $giftCards->denominations();

        $data = $request->validate([
            'amount' => ['required', 'numeric', Rule::in($denominations)],
            'send_to' => ['required', 'in:gift,self'],
            'recipient_name' => ['nullable', 'string', 'max:120', 'required_if:send_to,gift'],
            'recipient_email' => ['nullable', 'email', 'max:190', 'required_if:send_to,gift'],
            'sender_name' => ['nullable', 'string', 'max:120'],
            'message' => ['nullable', 'string', 'max:500'],
        ], [
            'amount.required' => 'أدخل قيمة بطاقة الهدايا.',
            'amount.numeric' => 'قيمة بطاقة الهدايا غير صالحة.',
            'amount.in' => 'اختر إحدى قيم بطاقات الهدايا المتاحة.',
            'send_to.required' => 'اختر طريقة الاستلام.',
            'send_to.in' => 'طريقة الاستلام المحددة غير صالحة.',
            'recipient_name.required_if' => 'أدخل اسم مستلم الهدية.',
            'recipient_email.required_if' => 'أدخل بريد مستلم الهدية.',
            'recipient_email.email' => 'أدخل بريداً إلكترونياً صحيحاً للمستلم.',
            'recipient_name.max' => 'اسم المستلم طويل جداً.',
            'sender_name.max' => 'اسم المرسل طويل جداً.',
            'message.max' => 'الرسالة المرفقة طويلة جداً (الحد الأقصى 500 حرف).',
        ], [
            'amount' => 'قيمة بطاقة الهدايا',
            'send_to' => 'طريقة الاستلام',
            'recipient_name' => 'اسم المستلم',
            'recipient_email' => 'بريد المستلم',
            'sender_name' => 'اسم المرسل',
            'message' => 'رسالة الهدية',
        ]);

        $user = $request->user();

        $card = DB::transaction(fn () => $giftCards->issue($user, $data));

        $mailer->giftCard($card);

        $recipientLabel = $data['send_to'] === 'self'
            ? 'نفسك'
            : $data['recipient_name'];

        return redirect()
            ->route('gift-cards.index')
            ->with('success', 'تم إصدار بطاقة الهدايا بنجاح وإرسالها إلى '.$recipientLabel.' بالبريد الإلكتروني.');
    }
}
