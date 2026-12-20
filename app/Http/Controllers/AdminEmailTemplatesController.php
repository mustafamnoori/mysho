<?php

namespace App\Http\Controllers;

use App\Models\EmailTemplate;
use App\Services\ActivityLogger;
use App\Services\EmailDemoData;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

class AdminEmailTemplatesController extends Controller
{
    public function edit(string $key)
    {
        $definition = EmailTemplate::definitions()[$key] ?? null;
        abort_if($definition === null, 404);

        $template = EmailTemplate::for($key);

        return view('admin.settings.mail.template', compact('key', 'definition', 'template'));
    }

    public function update(Request $request, string $key, ActivityLogger $logger)
    {
        $definition = EmailTemplate::definitions()[$key] ?? null;
        abort_if($definition === null, 404);

        $data = $request->validate([
            'subject' => 'required|string|max:200',
            'heading' => 'required|string|max:200',
            'intro' => 'nullable|string|max:2000',
            'body' => 'nullable|string|max:4000',
            'cta_label' => 'nullable|string|max:100',
            'footer_note' => 'nullable|string|max:500',
            'subtotal_label' => 'nullable|string|max:50',
            'shipping_label' => 'nullable|string|max:50',
            'total_label' => 'nullable|string|max:50',
        ], [], [
            'subject' => 'موضوع الرسالة',
            'heading' => 'عنوان الرسالة',
            'intro' => 'المقدمة',
            'body' => 'النص الأساسي',
            'cta_label' => 'نص الزر',
            'footer_note' => 'ملاحظة التذييل',
            'subtotal_label' => 'تسمية المجموع الفرعي',
            'shipping_label' => 'تسمية الشحن',
            'total_label' => 'تسمية الإجمالي',
        ]);

        $data['show_items'] = $request->boolean('show_items');
        $data['show_address'] = $request->boolean('show_address');
        $data['is_enabled'] = $definition['can_disable'] ? $request->boolean('is_enabled') : true;

        $existing = EmailTemplate::where('key', $key)->first();
        $before = $existing?->getAttributes() ?? [];

        $template = EmailTemplate::updateOrCreate(['key' => $key], $data);

        if ($existing) {
            $logger->updated($template, $before, $definition['label']);
        } else {
            $logger->created($template, $definition['label']);
        }

        return redirect()
            ->route('admin.settings.mail.templates.edit', $key)
            ->with('success', 'تم حفظ قالب «' . $definition['label'] . '» بنجاح.');
    }

    public function reset(string $key, ActivityLogger $logger)
    {
        $definition = EmailTemplate::definitions()[$key] ?? null;
        abort_if($definition === null, 404);

        $template = EmailTemplate::where('key', $key)->first();

        EmailTemplate::query()->where('key', $key)->delete();

        if ($template) {
            $logger->deleted($template, $definition['label']);
        }

        return redirect()
            ->route('admin.settings.mail.templates.edit', $key)
            ->with('success', 'تمت إعادة القالب إلى النص الافتراضي.');
    }

    public function preview(string $key)
    {
        $mailable = EmailDemoData::mailable($key);
        abort_if($mailable === null, 404);

        return response($mailable->render(), 200, [
            'Content-Type' => 'text/html; charset=UTF-8',
        ]);
    }

    public function sendTest(Request $request, string $key)
    {
        $definition = EmailTemplate::definitions()[$key] ?? null;
        abort_if($definition === null, 404);

        $data = $request->validate([
            'email' => 'required|email|max:255',
        ], [], ['email' => 'البريد']);

        $mailable = EmailDemoData::mailable($key);

        try {
            Mail::to($data['email'])->send($mailable);

            return back()->with('success', 'تم إرسال نسخة تجريبية من «' . $definition['label'] . '» إلى ' . $data['email'] . '.');
        } catch (Throwable $e) {
            Log::warning('Template test failed: ' . $e->getMessage());

            return back()->with('error', 'تعذّر إرسال النسخة التجريبية. تحقق من إعدادات البريد أولاً.');
        }
    }
}
