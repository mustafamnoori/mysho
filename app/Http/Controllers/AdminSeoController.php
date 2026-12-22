<?php

namespace App\Http\Controllers;

use App\Models\SeoSetting;
use App\Services\ActivityLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class AdminSeoController extends Controller
{
    public function index()
    {
        $setting = SeoSetting::current();

        return view('admin.settings.seo', compact('setting'));
    }

    public function update(Request $request, ActivityLogger $logger)
    {
        $data = $request->validate([
            'allow_indexing' => 'nullable|boolean',
            'site_name' => 'required|string|max:100',
            'site_title' => 'required|string|max:180',
            'site_description' => 'nullable|string|max:2000',
            'site_keywords' => 'nullable|string|max:1000',
            'og_image' => 'nullable|image|mimes:jpeg,png,jpg,gif,webp|max:3072',
            'twitter_handle' => 'nullable|string|max:50',
            'google_site_verification' => 'nullable|string|max:255',
            'contact_phone' => 'nullable|string|max:40',
            'contact_email' => 'nullable|email|max:150',
            'social_facebook' => 'nullable|url|max:255',
            'social_instagram' => 'nullable|url|max:255',
            'social_tiktok' => 'nullable|url|max:255',
        ], [
            'site_name.required' => 'أدخل اسم المتجر الظاهر في بيانات محركات البحث.',
            'site_name.max' => 'اسم المتجر يجب ألا يتجاوز 100 حرف.',
            'site_title.required' => 'أدخل عنوان الموقع الرئيسي لمحركات البحث.',
            'site_title.max' => 'عنوان الموقع يجب ألا يتجاوز 180 حرفاً.',
            'site_description.max' => 'وصف الموقع يجب ألا يتجاوز 2000 حرف.',
            'site_keywords.max' => 'الكلمات المفتاحية يجب ألا تتجاوز 1000 حرف.',
            'og_image.image' => 'صورة المشاركة يجب أن تكون ملف صورة صالحاً.',
            'og_image.mimes' => 'صيغة صورة المشاركة يجب أن تكون JPG أو PNG أو GIF أو WEBP.',
            'og_image.max' => 'حجم صورة المشاركة يجب ألا يتجاوز 3 ميجابايت.',
            'twitter_handle.max' => 'معرّف تويتر يجب ألا يتجاوز 50 حرفاً.',
            'google_site_verification.max' => 'رمز التحقق من Google يجب ألا يتجاوز 255 حرفاً.',
            'contact_phone.max' => 'رقم الهاتف يجب ألا يتجاوز 40 حرفاً.',
            'contact_email.email' => 'يرجى إدخال بريد إلكتروني صحيح للتواصل.',
            'contact_email.max' => 'بريد التواصل يجب ألا يتجاوز 150 حرفاً.',
            'social_facebook.url' => 'رابط فيسبوك يجب أن يكون رابطاً صحيحاً يبدأ بـ https://',
            'social_instagram.url' => 'رابط انستغرام يجب أن يكون رابطاً صحيحاً يبدأ بـ https://',
            'social_tiktok.url' => 'رابط تيك توك يجب أن يكون رابطاً صحيحاً يبدأ بـ https://',
        ], [
            'allow_indexing' => 'السماح لمحركات البحث بالفهرسة',
            'site_name' => 'اسم المتجر',
            'site_title' => 'عنوان الموقع',
            'site_description' => 'وصف الموقع',
            'site_keywords' => 'الكلمات المفتاحية',
            'og_image' => 'صورة المشاركة',
            'twitter_handle' => 'معرّف تويتر',
            'google_site_verification' => 'رمز تحقق Google',
            'contact_phone' => 'رقم هاتف التواصل',
            'contact_email' => 'بريد التواصل',
            'social_facebook' => 'رابط فيسبوك',
            'social_instagram' => 'رابط انستغرام',
            'social_tiktok' => 'رابط تيك توك',
        ]);

        $setting = SeoSetting::current();
        $isNew = ! $setting->exists;
        $before = $isNew ? [] : $setting->getAttributes();

        $oldImage = trim((string) ($setting->og_image ?? ''));
        $newImage = $oldImage !== '' ? $oldImage : null;

        if ($request->boolean('remove_og_image') && $newImage !== null) {
            $this->deleteStoredImage($newImage);
            $newImage = null;
        }

        if ($request->hasFile('og_image')) {
            $path = $request->file('og_image')->store('seo', 'public');

            if ($oldImage !== '' && $oldImage !== $path) {
                $this->deleteStoredImage($oldImage);
            }

            $newImage = $path;
        }

        $setting->fill([
            'allow_indexing' => $request->boolean('allow_indexing'),
            'site_name' => trim((string) $data['site_name']),
            'site_title' => trim((string) $data['site_title']),
            'site_description' => $this->nullableString($data['site_description'] ?? null),
            'site_keywords' => $this->nullableString($data['site_keywords'] ?? null),
            'og_image' => $newImage,
            'twitter_handle' => $this->nullableString($data['twitter_handle'] ?? null),
            'google_site_verification' => $this->nullableString($data['google_site_verification'] ?? null),
            'contact_phone' => $this->nullableString($data['contact_phone'] ?? null),
            'contact_email' => $this->nullableString($data['contact_email'] ?? null),
            'social_facebook' => $this->nullableString($data['social_facebook'] ?? null),
            'social_instagram' => $this->nullableString($data['social_instagram'] ?? null),
            'social_tiktok' => $this->nullableString($data['social_tiktok'] ?? null),
        ])->save();

        if ($isNew) {
            $logger->created($setting, 'إعدادات تحسين محركات البحث');
        } else {
            $setting->refresh();
            $logger->updated($setting, $before, 'إعدادات تحسين محركات البحث');
        }

        return back()->with('success', 'تم حفظ إعدادات تحسين محركات البحث بنجاح.');
    }

    public function reset(ActivityLogger $logger)
    {
        $setting = SeoSetting::query()->orderBy('id')->first();

        if ($setting) {
            $this->deleteStoredImage((string) ($setting->og_image ?? ''));
        }

        SeoSetting::query()->delete();

        if ($setting) {
            $logger->deleted($setting, 'إعدادات تحسين محركات البحث');
        }

        return back()->with('success', 'تمت إعادة إعدادات تحسين محركات البحث إلى الوضع الافتراضي.');
    }

    private function nullableString(mixed $value): ?string
    {
        if (! is_string($value) && ! is_numeric($value)) {
            return null;
        }

        $value = trim((string) $value);

        return $value !== '' ? $value : null;
    }

    private function deleteStoredImage(string $path): void
    {
        $path = trim($path);

        if ($path === '' || Str::startsWith($path, ['http://', 'https://'])) {
            return;
        }

        Storage::disk('public')->delete(ltrim($path, '/'));
    }
}
