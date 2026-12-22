<?php

namespace App\Http\Controllers;

use App\Models\LoyaltySetting;
use App\Models\LoyaltyTransaction;
use App\Models\User;
use App\Services\ActivityLogger;
use App\Services\LoyaltyService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AdminLoyaltyController extends Controller
{
    public function index(Request $request, LoyaltyService $loyalty)
    {
        $setting = LoyaltySetting::current();
        $search = trim((string) $request->q);

        $customersQuery = User::query()
            ->where(function ($query) {
                $query->whereNull('role')->orWhere('role', '!=', 'admin');
            });

        if ($search !== '') {
            $like = '%' . str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $search) . '%';

            $customersQuery->where(function ($query) use ($like) {
                $query->where('name', 'like', $like)
                    ->orWhere('email', 'like', $like)
                    ->orWhere('phone', 'like', $like);
            });
        }

        $customers = $customersQuery
            ->orderByDesc('loyalty_points')
            ->orderBy('name')
            ->paginate(12)
            ->withQueryString();

        $transactions = LoyaltyTransaction::with(['user', 'order'])
            ->latest('id')
            ->take(20)
            ->get();

        $stats = [
            'points_in_wallets' => (int) User::where('loyalty_points', '>', 0)->sum('loyalty_points'),
            'customers_with_points' => User::where('loyalty_points', '>', 0)->count(),
            'total_earned' => $loyalty->totalEarned(),
            'total_redeemed' => $loyalty->totalRedeemed(),
        ];

        return view('admin.loyalty.index', compact('setting', 'customers', 'transactions', 'stats', 'search'));
    }

    public function updateSettings(Request $request, ActivityLogger $logger)
    {
        $data = $request->validate([
            'earn_rate' => 'required|numeric|min:0|max:1000',
            'point_value' => 'required|numeric|min:0.01|max:100000',
            'min_redeem_points' => 'required|integer|min:1|max:1000000',
            'max_redeem_percent' => 'required|integer|min:1|max:100',
        ], [], [
            'earn_rate' => 'النقاط المكتسبة لكل 1,000 د.ع',
            'point_value' => 'قيمة النقطة',
            'min_redeem_points' => 'الحد الأدنى لاستخدام النقاط',
            'max_redeem_percent' => 'أقصى نسبة خصم بالنقاط',
        ]);

        $setting = LoyaltySetting::current();
        $isNew = ! $setting->exists;
        $before = $isNew ? [] : $setting->getAttributes();

        $setting->fill([
            'is_enabled' => $request->boolean('is_enabled'),
            'earn_rate' => (float) $data['earn_rate'],
            'point_value' => (float) $data['point_value'],
            'min_redeem_points' => (int) $data['min_redeem_points'],
            'max_redeem_percent' => (int) $data['max_redeem_percent'],
        ])->save();

        if ($isNew) {
            $logger->created($setting, 'إعدادات الولاء');
        } else {
            // تحديث القيم من قاعدة البيانات لتوحيد صيغة الأرقام قبل مقارنة الفروقات
            $setting->refresh();
            $logger->updated($setting, $before, 'إعدادات الولاء');
        }

        return back()->with('success', 'تم حفظ إعدادات نقاط الولاء بنجاح.');
    }

    public function toggleSettings(ActivityLogger $logger)
    {
        $setting = LoyaltySetting::current();
        $isNew = ! $setting->exists;
        $before = $isNew ? [] : $setting->getAttributes();
        $newState = ! $setting->enabled();

        $setting->fill(['is_enabled' => $newState])->save();

        if ($isNew) {
            $logger->created($setting, 'إعدادات الولاء');
        } else {
            $setting->refresh();
            $logger->updated($setting, $before, 'إعدادات الولاء');
        }

        return back()->with(
            'success',
            $newState
                ? 'تم تفعيل نظام نقاط الولاء بنجاح.'
                : 'تم إيقاف نظام نقاط الولاء مؤقتاً مع حفظ أرصدة العملاء.'
        );
    }

    public function resetSettings(ActivityLogger $logger)
    {
        $setting = LoyaltySetting::query()->orderBy('id')->first();

        LoyaltySetting::query()->delete();

        if ($setting) {
            $logger->deleted($setting, 'إعدادات الولاء');
        }

        return back()->with('success', 'تمت إعادة إعدادات الولاء إلى الوضع الافتراضي.');
    }

    public function adjustPoints(Request $request, User $user, ActivityLogger $logger, LoyaltyService $loyalty)
    {
        if ($user->role === 'admin') {
            return back()->with('error', 'تعديل النقاط متاح لحسابات العملاء فقط.');
        }

        $data = $request->validate([
            'loyalty_user_id' => 'nullable|integer',
            'points' => 'required|integer|not_in:0|min:-1000000|max:1000000',
            'description' => 'nullable|string|max:255',
        ], [
            'points.not_in' => 'أدخل عدد نقاط غير صفري (موجب للمنح أو سالب للخصم).',
        ], [
            'points' => 'عدد النقاط',
            'description' => 'سبب التعديل',
        ]);

        $delta = (int) $data['points'];
        $description = filled($data['description'] ?? null) ? trim($data['description']) : null;

        [$updated, $before] = DB::transaction(function () use ($user, $delta, $description, $loyalty) {
            $locked = User::whereKey($user->id)->lockForUpdate()->firstOrFail();
            $before = $locked->getAttributes();
            $newBalance = (int) $locked->loyalty_points + $delta;

            if ($newBalance < 0) {
                throw ValidationException::withMessages([
                    'points' => 'لا يمكن خصم أكثر من رصيد العميل الحالي (' . number_format(max(0, (int) $locked->loyalty_points)) . ' نقطة).',
                ]);
            }

            $loyalty->adjust($locked, $delta, $description, Auth::id());
            $locked->refresh();

            return [$locked, $before];
        });

        $logger->updated($updated, $before, $updated->email ?: $updated->name);

        $message = $delta > 0
            ? 'تمت إضافة ' . number_format($delta) . ' نقطة إلى رصيد ' . $updated->name . '.'
            : 'تم خصم ' . number_format(abs($delta)) . ' نقطة من رصيد ' . $updated->name . '.';

        return back()->with('success', $message);
    }
}
