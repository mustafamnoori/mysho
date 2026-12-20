<?php

namespace App\Http\Controllers;

use App\Mail\TestMail;
use App\Models\EmailTemplate;
use App\Models\MailSetting;
use App\Services\ActivityLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;
use Throwable;

class AdminMailSettingsController extends Controller
{
    public function index()
    {
        $setting = MailSetting::current() ?? new MailSetting([
            'provider' => 'log',
            'store_name' => MailSetting::branding()['store_name'],
            'brand_color' => '#ff3351',
            'from_address' => config('mail.from.address'),
            'from_name' => config('mail.from.name'),
            'is_enabled' => false,
        ]);

        $templates = [];

        foreach (EmailTemplate::definitions() as $key => $definition) {
            $templates[$key] = [
                'definition' => $definition,
                'template' => EmailTemplate::for($key),
            ];
        }

        return view('admin.settings.mail.index', compact('setting', 'templates'));
    }

    public function update(Request $request, ActivityLogger $logger)
    {
        $data = $request->validate([
            'provider' => 'required|in:gmail,custom,resend,log',
            'host' => 'required_if:provider,custom|nullable|string|max:255',
            'port' => 'required_if:provider,custom|nullable|integer|min:1|max:65535',
            'scheme' => 'nullable|in:tls,ssl,none',
            'username' => 'required_if:provider,gmail,custom|nullable|string|max:255',
            'password' => 'nullable|string|max:255',
            'api_key' => 'nullable|string|max:255',
            'from_address' => 'nullable|email|max:255',
            'from_name' => 'nullable|string|max:255',
            'store_name' => 'required|string|max:100',
            'brand_color' => ['required', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'support_email' => 'nullable|email|max:255',
            'footer_text' => 'nullable|string|max:500',
            'is_enabled' => 'nullable|boolean',
        ], [], [
            'provider' => 'طريقة الإرسال',
            'host' => 'خادم البريد',
            'port' => 'المنفذ',
            'scheme' => 'التشفير',
            'username' => 'اسم المستخدم',
            'password' => 'كلمة المرور',
            'api_key' => 'مفتاح Resend',
            'from_address' => 'بريد المرسل',
            'from_name' => 'اسم المرسل',
            'store_name' => 'اسم المتجر',
            'brand_color' => 'اللون الأساسي',
            'support_email' => 'بريد الدعم',
            'footer_text' => 'نص التذييل',
        ]);

        $existing = MailSetting::current();
        $before = $existing?->getAttributes() ?? [];
        $provider = $data['provider'];
        $password = (string) $request->input('password', '');
        $errors = [];

        if (in_array($provider, ['gmail', 'custom'], true)) {
            if ($password === '' && ! $existing?->password) {
                $errors['password'] = 'أدخل كلمة مرور الخادم.';
            }

            if ($provider === 'gmail') {
                $username = (string) ($data['username'] ?? '');

                if (! filter_var($username, FILTER_VALIDATE_EMAIL)) {
                    $errors['username'] = 'أدخل بريد Gmail بشكل صحيح.';
                }

                // إعدادات Gmail ثابتة، وبريد المرسل يجب أن يطابق الحساب.
                $data['host'] = 'smtp.gmail.com';
                $data['port'] = 587;
                $data['scheme'] = 'tls';
                $data['from_address'] = $username;
            }
        }

        if ($provider === 'resend' && blank($request->input('api_key')) && ! $existing?->api_key) {
            $errors['api_key'] = 'أدخل مفتاح Resend.';
        }

        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }

        $setting = $existing ?? new MailSetting();

        $setting->fill([
            'provider' => $provider,
            'host' => $data['host'] ?? null,
            'port' => $data['port'] ?? null,
            'scheme' => $data['scheme'] ?? 'tls',
            'username' => $data['username'] ?? null,
            'from_address' => $data['from_address'] ?? null,
            'from_name' => $data['from_name'] ?? null,
            'store_name' => $data['store_name'],
            'brand_color' => $data['brand_color'],
            'support_email' => $data['support_email'] ?? null,
            'footer_text' => $data['footer_text'] ?? null,
            'is_enabled' => $request->boolean('is_enabled'),
        ]);

        if ($password !== '') {
            $setting->password = $password;
        }

        if (filled($request->input('api_key'))) {
            $setting->api_key = $request->input('api_key');
        }

        $setting->save();

        if ($existing) {
            $logger->updated($setting, $before, 'إعدادات البريد الإلكتروني');
        } else {
            $logger->created($setting, 'إعدادات البريد الإلكتروني');
        }

        return back()->with('success', 'تم حفظ إعدادات البريد بنجاح.');
    }

    public function reset(ActivityLogger $logger)
    {
        $setting = MailSetting::current();

        MailSetting::query()->delete();

        if ($setting) {
            $logger->deleted($setting, 'إعدادات البريد الإلكتروني');
        }

        return back()->with('success', 'تمت إعادة الإعدادات إلى قيم ملف .env.');
    }

    public function sendTest(Request $request)
    {
        $data = $request->validate([
            'email' => 'required|email|max:255',
        ], [], ['email' => 'البريد']);

        try {
            Mail::to($data['email'])->send(new TestMail());

            return back()->with('success', 'تم إرسال رسالة تجريبية إلى ' . $data['email'] . '. تحقق من صندوق الوارد ومجلد السبام.');
        } catch (Throwable $e) {
            Log::warning('Mail test failed: ' . $e->getMessage());

            return back()->with('error', 'تعذّر إرسال الرسالة التجريبية. تحقق من بيانات الخادم وكلمة المرور ثم حاول مجدداً.');
        }
    }
}
