<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\WhatsAppSetting;
use App\Services\ReferralService;
use App\Services\StoreMailer;
use App\Services\WhatsApp\PhoneNormalizer;
use App\Services\WhatsApp\WhatsAppNotifier;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class RegisteredUserController extends Controller
{
    /**
     * Display the registration view.
     */
    public function create(Request $request, ReferralService $referrals): View
    {
        $code = $request->filled('ref')
            ? (string) $request->query('ref')
            : (string) $request->session()->get('referral_code');

        $referrer = $referrals->findByCode($code);

        if ($referrer && $request->filled('ref')) {
            $request->session()->put('referral_code', $referrer->referral_code);
        }

        return view('auth.register', [
            'referrer' => $referrer,
            'referralSettings' => $referrals->settings(),
        ]);
    }

    /**
     * Handle an incoming registration request.
     *
     * @throws ValidationException
     */
    public function store(
        Request $request,
        StoreMailer $mailer,
        WhatsAppNotifier $whatsapp,
        ReferralService $referrals,
    ): RedirectResponse {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:'.User::class],
            'phone' => ['nullable', 'string', 'max:20'],
            'whatsapp_opt_in' => ['nullable', 'boolean'],
            'referral_code' => ['nullable', 'string', 'max:20'],
            'password' => ['required', 'confirmed', Rules\Password::defaults()],
        ], [], [
            'name' => 'الاسم',
            'email' => 'البريد الإلكتروني',
            'phone' => 'رقم الواتساب',
            'whatsapp_opt_in' => 'الموافقة على رسائل واتساب',
            'referral_code' => 'كود الإحالة',
            'password' => 'كلمة المرور',
        ]);

        $consent = $request->boolean('whatsapp_opt_in');
        $phone = null;

        if (filled($data['phone'] ?? null)) {
            $country = WhatsAppSetting::current()?->countryCode() ?? '964';
            $phone = PhoneNormalizer::normalize($data['phone'], $country);

            if (! $phone) {
                throw ValidationException::withMessages([
                    'phone' => 'رقم الواتساب غير صالح. استخدم صيغة مثل 07701234567.',
                ]);
            }
        }

        if ($consent && ! $phone) {
            throw ValidationException::withMessages([
                'phone' => 'أدخل رقم واتساب صالحاً حتى نتمكن من إرسال التحديثات إليه.',
            ]);
        }

        $user = User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'phone' => $phone,
            'whatsapp_opt_in_at' => $consent ? now() : null,
            'password' => Hash::make($data['password']),
        ]);

        $referralCode = filled($data['referral_code'] ?? null)
            ? $data['referral_code']
            : $request->session()->get('referral_code');

        $referral = $referrals->attach($user, $referralCode);
        $request->session()->forget('referral_code');

        event(new Registered($user));

        Auth::login($user);

        $mailer->welcome($user);

        // رسالة الترحيب عبر واتساب لا تُفشل التسجيل أبداً.
        $whatsapp->welcome($user);

        $redirect = redirect(route('products.index', absolute: false));

        if ($referral) {
            $referral->loadMissing('referrer');

            $redirect->with(
                'success',
                'مرحباً بك! تم ربط دعوتك من ' . ($referral->referrer?->name ?? 'صديقك')
                . '. نفّذ أول طلب لتحصل أنت وداعيك على نقاط المكافأة.'
            );
        }

        return $redirect;
    }
}
