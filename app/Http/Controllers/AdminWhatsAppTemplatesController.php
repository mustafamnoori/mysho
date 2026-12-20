<?php

namespace App\Http\Controllers;

use App\Models\WhatsAppTemplate;
use App\Services\ActivityLogger;
use App\Services\EmailTemplateRenderer;
use App\Services\WhatsApp\WhatsAppDemoData;
use App\Services\WhatsApp\WhatsAppNotifier;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use RuntimeException;
use Throwable;

class AdminWhatsAppTemplatesController extends Controller
{
    public function edit(string $key)
    {
        $definition = WhatsAppTemplate::definitions()[$key] ?? null;
        abort_if($definition === null, 404);

        $template = WhatsAppTemplate::for($key);
        $preview = WhatsAppDemoData::preview($key);

        return view('admin.settings.whatsapp.template', compact('key', 'definition', 'template', 'preview'));
    }

    public function update(Request $request, string $key, ActivityLogger $logger)
    {
        $definition = WhatsAppTemplate::definitions()[$key] ?? null;
        abort_if($definition === null, 404);

        $data = $request->validate([
            'template_name' => 'nullable|string|max:100',
            'language' => 'nullable|string|max:10',
            'body' => 'required|string|max:4000',
            'param_keys' => 'nullable|array',
            'param_keys.*' => 'string|in:' . implode(',', $definition['placeholders']),
        ], [], [
            'template_name' => 'اسم قالب Meta',
            'language' => 'لغة القالب',
            'body' => 'نص الرسالة',
            'param_keys' => 'متغيّرات القالب',
        ]);

        $params = array_values(array_intersect(
            $definition['placeholders'],
            $data['param_keys'] ?? [],
        ));

        $existing = WhatsAppTemplate::where('key', $key)->first();
        $before = $existing?->getAttributes() ?? [];

        $template = WhatsAppTemplate::updateOrCreate(['key' => $key], [
            'template_name' => $data['template_name'] ?? $definition['template_name'],
            'language' => $data['language'] ?? 'ar',
            'body' => $data['body'],
            'params' => $params,
            'is_enabled' => $definition['can_disable'] ? $request->boolean('is_enabled') : true,
        ]);

        if ($existing) {
            $logger->updated($template, $before, $definition['label']);
        } else {
            $logger->created($template, $definition['label']);
        }

        return redirect()
            ->route('admin.settings.whatsapp.templates.edit', $key)
            ->with('success', 'تم حفظ قالب «' . $definition['label'] . '» بنجاح.');
    }

    public function reset(string $key, ActivityLogger $logger)
    {
        $definition = WhatsAppTemplate::definitions()[$key] ?? null;
        abort_if($definition === null, 404);

        $template = WhatsAppTemplate::where('key', $key)->first();

        WhatsAppTemplate::query()->where('key', $key)->delete();

        if ($template) {
            $logger->deleted($template, $definition['label']);
        }

        return redirect()
            ->route('admin.settings.whatsapp.templates.edit', $key)
            ->with('success', 'تمت إعادة القالب إلى النص الافتراضي.');
    }

    public function preview(string $key)
    {
        $definition = WhatsAppTemplate::definitions()[$key] ?? null;
        abort_if($definition === null, 404);

        $template = WhatsAppTemplate::for($key);
        $variables = WhatsAppDemoData::variables($key);
        $body = EmailTemplateRenderer::plain($template?->body, $variables);

        return response()
            ->view('admin.settings.whatsapp.preview', [
                'definition' => $definition,
                'template' => $template,
                'body' => $body,
                'variables' => $variables,
            ])
            ->header('Content-Type', 'text/html; charset=UTF-8');
    }

    public function sendTest(Request $request, string $key, WhatsAppNotifier $notifier)
    {
        $definition = WhatsAppTemplate::definitions()[$key] ?? null;
        abort_if($definition === null, 404);

        $data = $request->validate([
            'phone' => 'required|string|max:20',
        ], [], ['phone' => 'رقم الهاتف']);

        try {
            $to = $notifier->sendDemo($key, $data['phone']);

            return back()->with('success', 'تم إرسال نسخة تجريبية من «' . $definition['label'] . '» إلى +' . $to . '.');
        } catch (RuntimeException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        } catch (Throwable $e) {
            Log::warning('WhatsApp template test failed: ' . $e->getMessage());

            return back()->withInput()->with('error', 'تعذّر إرسال النسخة التجريبية. تحقق من إعدادات واتساب أولاً.');
        }
    }
}
