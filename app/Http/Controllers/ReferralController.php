<?php

namespace App\Http\Controllers;

use App\Models\Referral;
use App\Services\LoyaltyService;
use App\Services\ReferralService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ReferralController extends Controller
{
    /**
     * رابط الدعوة القصير: يحفظ كود الإحالة في الجلسة ثم يوجّه للتسجيل.
     */
    public function join(Request $request, string $code, ReferralService $referrals)
    {
        if (Auth::check()) {
            return redirect()->route('products.index');
        }

        $referrer = $referrals->findByCode($code);

        if (! $referrer) {
            $request->session()->forget('referral_code');

            return redirect()->route('register')
                ->with('error', 'رابط الإحالة غير صالح. يمكنك التسجيل بشكل عادي.');
        }

        $request->session()->put('referral_code', $referrer->referral_code);

        return redirect()->route('register');
    }

    /**
     * صفحة «دعوة الأصدقاء»: رابط العميل الخاص وإحالاته ومكافآتها.
     */
    public function index(Request $request, ReferralService $referrals, LoyaltyService $loyalty)
    {
        $user = $request->user();
        $settings = $referrals->settings();
        $programEnabled = $referrals->enabled();
        $loyaltyEnabled = $loyalty->enabled();
        $code = $referrals->codeFor($user);
        $link = route('referrals.join', ['code' => $code]);

        $shareText = $programEnabled
            ? "تسوّق من متجري عبر رابط دعوتي: احصل على {$settings->referred_points} نقطة مكافأة بعد تأكيد أو تسليم أول طلب، وسأحصل أنا أيضاً على {$settings->referrer_points} نقطة. {$link}"
            : "تسوّق من متجري عبر رابط دعوتي: {$link}";

        $whatsappShareUrl = 'https://wa.me/?text='.rawurlencode($shareText);

        $invited = Referral::where('referrer_id', $user->id)
            ->with('referred')
            ->latest('id')
            ->paginate(10);

        $received = $user->referralReceived()->with(['referrer', 'order'])->first();

        $stats = [
            'invited' => Referral::where('referrer_id', $user->id)->count(),
            'rewarded' => Referral::where('referrer_id', $user->id)
                ->where('status', Referral::STATUS_REWARDED)
                ->count(),
            'points_earned' => (int) Referral::where('referrer_id', $user->id)
                ->where('status', Referral::STATUS_REWARDED)
                ->sum('referrer_points'),
        ];

        return view('referrals.index', compact(
            'user',
            'settings',
            'programEnabled',
            'loyaltyEnabled',
            'code',
            'link',
            'whatsappShareUrl',
            'invited',
            'received',
            'stats',
        ));
    }
}
