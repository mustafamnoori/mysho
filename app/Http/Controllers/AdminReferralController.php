<?php

namespace App\Http\Controllers;

use App\Models\Referral;
use App\Models\ReferralSetting;
use App\Services\ActivityLogger;
use App\Services\LoyaltyService;
use Illuminate\Http\Request;

class AdminReferralController extends Controller
{
    public function index(Request $request, LoyaltyService $loyalty)
    {
        $setting = ReferralSetting::current();
        $loyaltyEnabled = $loyalty->enabled();
        $search = trim((string) $request->q);

        $query = Referral::with(['referrer', 'referred', 'order'])->latest('id');

        if ($search !== '') {
            $like = '%' . str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $search) . '%';

            $query->where(function ($q) use ($like) {
                $q->where('referral_code', 'like', $like)
                    ->orWhereHas('referrer', function ($userQuery) use ($like) {
                        $userQuery->where('name', 'like', $like)
                            ->orWhere('email', 'like', $like);
                    })
                    ->orWhereHas('referred', function ($userQuery) use ($like) {
                        $userQuery->where('name', 'like', $like)
                            ->orWhere('email', 'like', $like);
                    });
            });
        }

        $referrals = $query->paginate(12)->withQueryString();

        $rewarded = Referral::where('status', Referral::STATUS_REWARDED);

        $stats = [
            'total' => Referral::count(),
            'rewarded' => (clone $rewarded)->count(),
            'pending' => Referral::where('status', Referral::STATUS_PENDING)->count(),
            'referrer_points' => (int) (clone $rewarded)->sum('referrer_points'),
            'referred_points' => (int) (clone $rewarded)->sum('referred_points'),
        ];

        return view('admin.referrals.index', compact('setting', 'loyaltyEnabled', 'referrals', 'stats', 'search'));
    }

    public function updateSettings(Request $request, ActivityLogger $logger)
    {
        $data = $request->validate([
            'referrer_points' => 'required|integer|min:0|max:1000000',
            'referred_points' => 'required|integer|min:0|max:1000000',
        ], [], [
            'referrer_points' => 'مكافأة صاحب الدعوة',
            'referred_points' => 'مكافأة العميل المدعو',
        ]);

        $setting = ReferralSetting::current();
        $isNew = ! $setting->exists;
        $before = $isNew ? [] : $setting->getAttributes();

        $setting->fill([
            'is_enabled' => $request->boolean('is_enabled'),
            'referrer_points' => (int) $data['referrer_points'],
            'referred_points' => (int) $data['referred_points'],
        ])->save();

        if ($isNew) {
            $logger->created($setting, 'إعدادات الإحالة');
        } else {
            $setting->refresh();
            $logger->updated($setting, $before, 'إعدادات الإحالة');
        }

        return back()->with('success', 'تم حفظ إعدادات برنامج الإحالة بنجاح.');
    }

    public function resetSettings(ActivityLogger $logger)
    {
        $setting = ReferralSetting::query()->orderBy('id')->first();

        ReferralSetting::query()->delete();

        if ($setting) {
            $logger->deleted($setting, 'إعدادات الإحالة');
        }

        return back()->with('success', 'تمت إعادة إعدادات برنامج الإحالة إلى الوضع الافتراضي.');
    }
}
