<?php

namespace App\Http\Controllers;

use App\Models\GiftCard;
use App\Models\GiftCardSetting;
use App\Models\GiftCardTransaction;
use App\Services\ActivityLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class AdminGiftCardController extends Controller
{
    public function index(Request $request)
    {
        $setting = GiftCardSetting::current();
        $search = trim((string) $request->q);
        $status = in_array($request->status, ['active', 'used', 'disabled', 'expired'], true)
            ? $request->status
            : null;

        $query = GiftCard::with(['purchaser', 'recipient'])->latest('id');

        if ($search !== '') {
            $like = '%' . str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $search) . '%';

            $query->where(function ($q) use ($like) {
                $q->where('code', 'like', $like)
                    ->orWhere('recipient_name', 'like', $like)
                    ->orWhere('recipient_email', 'like', $like)
                    ->orWhere('sender_name', 'like', $like)
                    ->orWhereHas('purchaser', function ($u) use ($like) {
                        $u->where('name', 'like', $like)->orWhere('email', 'like', $like);
                    })
                    ->orWhereHas('recipient', function ($u) use ($like) {
                        $u->where('name', 'like', $like)->orWhere('email', 'like', $like);
                    });
            });
        }

        if ($status === 'active') {
            $query->where('status', GiftCard::STATUS_ACTIVE)
                ->where('balance', '>', 0)
                ->where(function ($q) {
                    $q->whereNull('expires_at')->orWhere('expires_at', '>', now());
                });
        } elseif ($status === 'used') {
            $query->where('status', GiftCard::STATUS_USED);
        } elseif ($status === 'disabled') {
            $query->where('status', GiftCard::STATUS_DISABLED);
        } elseif ($status === 'expired') {
            $query->where('status', GiftCard::STATUS_ACTIVE)
                ->whereNotNull('expires_at')
                ->where('expires_at', '<=', now());
        }

        $cards = $query->paginate(12)->withQueryString();

        $stats = [
            'total' => GiftCard::count(),
            'active' => GiftCard::where('status', GiftCard::STATUS_ACTIVE)
                ->where('balance', '>', 0)
                ->where(function ($q) {
                    $q->whereNull('expires_at')->orWhere('expires_at', '>', now());
                })
                ->count(),
            'used' => GiftCard::where('status', GiftCard::STATUS_USED)->count(),
            'disabled' => GiftCard::where('status', GiftCard::STATUS_DISABLED)->count(),
            'total_issued' => (float) GiftCard::sum('initial_balance'),
            'total_remaining' => (float) GiftCard::sum('balance'),
        ];

        $transactions = GiftCardTransaction::with(['giftCard', 'order', 'user'])
            ->latest('id')
            ->take(20)
            ->get();

        return view('admin.gift-cards.index', compact(
            'setting',
            'cards',
            'stats',
            'transactions',
            'search',
            'status',
        ));
    }

    public function updateSettings(Request $request, ActivityLogger $logger)
    {
        $data = $request->validate([
            'min_amount' => 'required|numeric|min:1|max:10000000',
            'max_amount' => 'required|numeric|min:1|max:10000000|gte:min_amount',
            'expiry_days' => 'required|integer|min:0|max:3650',
        ], [
            'min_amount.required' => 'أدخل الحد الأدنى لقيمة بطاقة الهدايا.',
            'min_amount.numeric' => 'الحد الأدنى يجب أن يكون رقماً.',
            'max_amount.required' => 'أدخل الحد الأقصى لقيمة بطاقة الهدايا.',
            'max_amount.numeric' => 'الحد الأقصى يجب أن يكون رقماً.',
            'max_amount.gte' => 'يجب أن يكون الحد الأقصى أكبر من أو يساوي الحد الأدنى.',
            'expiry_days.required' => 'أدخل مدة صلاحية البطاقة.',
            'expiry_days.integer' => 'مدة الصلاحية يجب أن تكون عدداً صحيحاً من الأيام.',
            'expiry_days.min' => 'مدة الصلاحية لا يمكن أن تكون سالبة.',
        ], [
            'min_amount' => 'الحد الأدنى لقيمة البطاقة',
            'max_amount' => 'الحد الأقصى لقيمة البطاقة',
            'expiry_days' => 'صلاحية البطاقة بالأيام',
        ]);

        if ((float) $data['min_amount'] > (float) $data['max_amount']) {
            throw ValidationException::withMessages([
                'max_amount' => 'يجب أن يكون الحد الأقصى أكبر من أو يساوي الحد الأدنى.',
            ]);
        }

        $setting = GiftCardSetting::current();
        $isNew = ! $setting->exists;
        $before = $isNew ? [] : $setting->getAttributes();

        $setting->fill([
            'is_enabled' => $request->boolean('is_enabled'),
            'min_amount' => (float) $data['min_amount'],
            'max_amount' => (float) $data['max_amount'],
            'expiry_days' => (int) $data['expiry_days'],
        ])->save();

        if ($isNew) {
            $logger->created($setting, 'إعدادات بطاقات الهدايا');
        } else {
            $setting->refresh();
            $logger->updated($setting, $before, 'إعدادات بطاقات الهدايا');
        }

        return back()->with('success', 'تم حفظ إعدادات بطاقات الهدايا بنجاح.');
    }

    public function toggleSettings(ActivityLogger $logger)
    {
        $setting = GiftCardSetting::current();
        $isNew = ! $setting->exists;
        $before = $isNew ? [] : $setting->getAttributes();
        $newState = ! $setting->enabled();

        $setting->fill(['is_enabled' => $newState])->save();

        if ($isNew) {
            $logger->created($setting, 'إعدادات بطاقات الهدايا');
        } else {
            $setting->refresh();
            $logger->updated($setting, $before, 'إعدادات بطاقات الهدايا');
        }

        return back()->with(
            'success',
            $newState
                ? 'تم تفعيل نظام بطاقات الهدايا بنجاح.'
                : 'تم إيقاف إصدار بطاقات الهدايا الجديدة مؤقتاً، وتبقى البطاقات الصادرة قابلة للاستخدام.'
        );
    }

    public function resetSettings(ActivityLogger $logger)
    {
        $setting = GiftCardSetting::query()->orderBy('id')->first();

        GiftCardSetting::query()->delete();

        if ($setting) {
            $logger->deleted($setting, 'إعدادات بطاقات الهدايا');
        }

        return back()->with('success', 'تمت إعادة إعدادات بطاقات الهدايا إلى الوضع الافتراضي.');
    }

    public function toggleStatus(GiftCard $giftCard, ActivityLogger $logger)
    {
        if ($giftCard->status === GiftCard::STATUS_USED) {
            return back()->with('error', 'لا يمكن تعديل حالة بطاقة هدايا مستخدمة بالكامل.');
        }

        $before = $giftCard->getAttributes();

        if ($giftCard->status === GiftCard::STATUS_DISABLED) {
            if ((float) $giftCard->balance <= 0.009) {
                return back()->with('error', 'لا يمكن تفعيل بطاقة هدايا نفد رصيدها بالكامل.');
            }

            if ($giftCard->isExpired()) {
                return back()->with('error', 'لا يمكن تفعيل بطاقة هدايا منتهية الصلاحية.');
            }

            $giftCard->update([
                'status' => GiftCard::STATUS_ACTIVE,
                'redeemed_at' => null,
            ]);

            $message = 'تم تفعيل بطاقة الهدايا ' . $giftCard->code . '.';
        } else {
            $giftCard->update(['status' => GiftCard::STATUS_DISABLED]);

            $message = 'تم تعطيل بطاقة الهدايا ' . $giftCard->code . '.';
        }

        $giftCard->refresh();
        $logger->updated($giftCard, $before, $giftCard->code);

        return back()->with('success', $message);
    }

    public function adjustBalance(Request $request, GiftCard $giftCard, ActivityLogger $logger)
    {
        $data = $request->validate([
            'amount' => 'required|numeric|not_in:0',
            'description' => 'nullable|string|max:255',
        ], [
            'amount.required' => 'أدخل مبلغ التعديل (موجب للزيادة أو سالب للخصم).',
            'amount.numeric' => 'مبلغ التعديل يجب أن يكون رقماً.',
            'amount.not_in' => 'مبلغ التعديل لا يمكن أن يكون صفراً.',
            'description.max' => 'الوصف طويل جداً (الحد الأقصى 255 حرفاً).',
        ], [
            'amount' => 'مبلغ التعديل',
            'description' => 'وصف التعديل',
        ]);

        $amount = round((float) $data['amount'], 2);
        $newBalance = round((float) $giftCard->balance + $amount, 2);

        if ($newBalance < 0) {
            throw ValidationException::withMessages([
                'amount' => 'لا يمكن أن يصبح رصيد البطاقة سالباً؛ الرصيد الحالي ' . number_format((float) $giftCard->balance, 0) . ' د.ع.',
            ]);
        }

        if ($newBalance > 10000000) {
            throw ValidationException::withMessages([
                'amount' => 'رصيد البطاقة بعد التعديل يتجاوز الحد المسموح (10,000,000 د.ع).',
            ]);
        }

        $before = $giftCard->getAttributes();

        if ($newBalance <= 0.009) {
            $newBalance = 0.0;
            $giftCard->status = GiftCard::STATUS_USED;
            $giftCard->redeemed_at = now();
        } elseif ($giftCard->status === GiftCard::STATUS_USED) {
            if ($giftCard->isExpired()) {
                throw ValidationException::withMessages([
                    'amount' => 'لا يمكن إعادة تفعيل بطاقة منتهية الصلاحية عبر تعديل الرصيد.',
                ]);
            }

            $giftCard->status = GiftCard::STATUS_ACTIVE;
            $giftCard->redeemed_at = null;
        }

        $giftCard->balance = $newBalance;
        $giftCard->save();

        $giftCard->transactions()->create([
            'user_id' => $giftCard->recipient_user_id,
            'type' => 'adjust',
            'amount' => $amount,
            'balance_after' => $newBalance,
            'description' => filled($data['description'] ?? null)
                ? trim((string) $data['description'])
                : 'تعديل إداري لرصيد البطاقة',
            'created_by' => Auth::id(),
        ]);

        $giftCard->refresh();
        $logger->updated($giftCard, $before, $giftCard->code);

        return back()->with('success', 'تم تعديل رصيد بطاقة الهدايا ' . $giftCard->code . ' بنجاح.');
    }
}
