<?php

namespace App\Http\Controllers;

use App\Models\WhatsAppMessage;
use App\Models\WhatsAppSetting;
use App\Models\WhatsAppTemplate;
use App\Services\ActivityLogger;
use App\Services\WhatsApp\PhoneNormalizer;
use App\Services\WhatsApp\WhatsAppNotifier;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Throwable;

class AdminWhatsAppController extends Controller
{
    public function index()
    {
        $setting = WhatsAppSetting::current() ?? new WhatsAppSetting([
            'provider' => 'log',
            'api_version' => 'v23.0',
            'country_code' => '964',
            'low_stock_threshold' => 5,
            'store_name' => WhatsAppSetting::branding()['store_name'],
            'is_enabled' => false,
        ]);

        $templates = [];

        foreach (WhatsAppTemplate::definitions() as $key => $definition) {
            $templates[$key] = [
                'definition' => $definition,
                'template' => WhatsAppTemplate::for($key),
            ];
        }

        $messages = WhatsAppMessage::query()->latest('id')->limit(50)->get();

        $isActive = $setting->is_enabled && $setting->provider !== 'log';

        return view('admin.settings.whatsapp.index', compact('setting', 'templates', 'messages', 'isActive'));
    }

    public function update(Request $request, ActivityLogger $logger)
    {
        $data = $request->validate([
            'provider' => 'required|in:log,ultramsg,cloud',
            'is_enabled' => 'nullable|boolean',
            'country_code' => ['required', 'regex:/^\d{1,4}$/'],
            'admin_phone' => 'nullable|string|max:20',
            'low_stock_threshold' => 'required|integer|min:0|max:100000',
            'store_name' => 'required|string|max:100',

            // Meta
            'phone_number_id' => 'required_if:provider,cloud|nullable|string|max:50',
            'waba_id' => 'nullable|string|max:50',
            'api_version' => 'nullable|string|max:10',
            'verify_token' => 'nullable|string|max:100',
            'access_token' => 'nullable|string|max:2000',

            // UltraMsg
            'instance_id' => 'required_if:provider,ultramsg|nullable|string|max:50',
            'instance_token' => 'nullable|string|max:2000',
        ], [], [
            'provider' => 'طريقة الإرسال',
            'country_code' => 'رمز الدولة',
            'admin_phone' => 'رقم واتساب المدير',
            'low_stock_threshold' => 'حدّ تنبيه المخزون',
            'store_name' => 'اسم المتجر',
            'phone_number_id' => 'Phone Number ID',
            'waba_id' => 'WABA ID',
            'api_version' => 'إصدار API',
            'verify_token' => 'Verify Token',
            'access_token' => 'Access Token',
            'instance_id' => 'Instance ID',
            'instance_token' => 'UltraMsg Token',
        ]);

        $existing = WhatsAppSetting::current();
        $before = $existing?->getAttributes() ?? [];
        $provider = $data['provider'];
        $errors = [];

        $adminPhone = null;

        if (filled($data['admin_phone'] ?? null)) {
            $adminPhone = PhoneNormalizer::normalize($data['admin_phone'], $data['country_code']);

            if (! $adminPhone) {
                $errors['admin_phone'] = 'رقم واتساب المدير غير صالح. استخدم صيغة مثل 07701234567.';
            }
        }

        if ($provider === 'cloud') {
            if (blank($request->input('access_token')) && ! $existing?->getRawOriginal('access_token')) {
                $errors['access_token'] = 'أدخل Access Token الخاص بـ Meta.';
            }

            if (blank($data['api_version'] ?? null)) {
                $data['api_version'] = 'v23.0';
            }
        }

        if ($provider === 'ultramsg' && blank($request->input('instance_token')) && ! $existing?->getRawOriginal('instance_token')) {
            $errors['instance_token'] = 'أدخل Token الخاص بـ UltraMsg.';
        }

        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }

        $setting = $existing ?? new WhatsAppSetting();

        $setting->fill([
            'provider' => $provider,
            'country_code' => $data['country_code'],
            'admin_phone' => $adminPhone,
            'low_stock_threshold' => (int) $data['low_stock_threshold'],
            'store_name' => $data['store_name'],
            'phone_number_id' => $data['phone_number_id'] ?? null,
            'waba_id' => $data['waba_id'] ?? null,
            'api_version' => $data['api_version'] ?? 'v23.0',
            'verify_token' => $data['verify_token'] ?? null,
            'instance_id' => $data['instance_id'] ?? null,
            'is_enabled' => $request->boolean('is_enabled'),
        ]);

        if (filled($request->input('access_token'))) {
            $setting->access_token = $request->input('access_token');
        }

        if (filled($request->input('instance_token'))) {
            $setting->instance_token = $request->input('instance_token');
        }

        $setting->save();

        if ($existing) {
            $logger->updated($setting, $before, 'إعدادات واتساب');
        } else {
            $logger->created($setting, 'إعدادات واتساب');
        }

        return back()->with('success', 'تم حفظ إعدادات واتساب بنجاح.');
    }

    public function reset(ActivityLogger $logger)
    {
        $setting = WhatsAppSetting::current();

        WhatsAppSetting::query()->delete();

        if ($setting) {
            $logger->deleted($setting, 'إعدادات واتساب');
        }

        return back()->with('success', 'تمت إعادة إعدادات واتساب إلى الوضع الافتراضي (تسجيل فقط).');
    }

    public function sendTest(Request $request, WhatsAppNotifier $notifier)
    {
        $data = $request->validate([
            'phone' => 'required|string|max:20',
        ], [], ['phone' => 'رقم الهاتف']);

        try {
            $to = $notifier->sendTest($data['phone']);

            return back()->with('success', 'تم إرسال رسالة واتساب تجريبية إلى +' . $to . '. تحقق من المحادثة.');
        } catch (RuntimeException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        } catch (Throwable $e) {
            Log::warning('WhatsApp test failed: ' . $e->getMessage());

            return back()->withInput()->with('error', 'تعذّر إرسال الرسالة التجريبية. تحقق من بيانات المزوّد ثم حاول مجدداً.');
        }
    }

    public function resend(WhatsAppMessage $message, WhatsAppNotifier $notifier)
    {
        if ($notifier->resend($message)) {
            return back()->with('success', 'تمت إعادة إرسال الرسالة إلى +' . $message->recipient . '.');
        }

        return back()->with('error', 'تعذّرت إعادة الإرسال. تحقق من إعدادات واتساب وسجل الخطأ.');
    }
}
