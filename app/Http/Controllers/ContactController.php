<?php

namespace App\Http\Controllers;

use App\Models\ContactMessage;
use App\Services\StoreMailer;
use App\Services\WhatsApp\WhatsAppNotifier;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Throwable;

class ContactController extends Controller
{
    /**
     * استقبال رسالة من نموذج «اتصل بنا» وحفظها وإشعار الإدارة.
     */
    public function store(Request $request, StoreMailer $mailer, WhatsAppNotifier $notifier): RedirectResponse
    {
        // حقل فخّ (Honeypot): يملؤه الروبوتات فقط، لذا نتجاهل الطلب بصمت.
        if (filled($request->input('website'))) {
            return $this->successRedirect();
        }

        $data = $request->validate([
            'name' => 'required|string|max:120',
            'email' => 'required|email|max:150',
            'phone' => ['nullable', 'string', 'max:40', 'regex:/^[0-9+\-\s()]{7,40}$/'],
            'subject' => 'required|string|max:180',
            'message' => 'required|string|min:10|max:5000',
        ], [
            'name.required' => 'يرجى إدخال الاسم.',
            'name.max' => 'الاسم يجب ألا يتجاوز 120 حرفاً.',
            'email.required' => 'يرجى إدخال البريد الإلكتروني.',
            'email.email' => 'يرجى إدخال بريد إلكتروني صحيح.',
            'email.max' => 'البريد الإلكتروني يجب ألا يتجاوز 150 حرفاً.',
            'phone.max' => 'رقم الهاتف يجب ألا يتجاوز 40 حرفاً.',
            'phone.regex' => 'يرجى إدخال رقم هاتف صحيح (أرقام ورمز + ومسافات فقط).',
            'subject.required' => 'يرجى إدخال موضوع الرسالة.',
            'subject.max' => 'الموضوع يجب ألا يتجاوز 180 حرفاً.',
            'message.required' => 'يرجى كتابة نص الرسالة.',
            'message.min' => 'نص الرسالة قصير جداً؛ اكتب 10 أحرف على الأقل.',
            'message.max' => 'نص الرسالة يجب ألا يتجاوز 5000 حرف.',
        ], [
            'name' => 'الاسم',
            'email' => 'البريد الإلكتروني',
            'phone' => 'رقم الهاتف',
            'subject' => 'الموضوع',
            'message' => 'نص الرسالة',
        ]);

        $message = ContactMessage::create([
            'name' => trim((string) $data['name']),
            'email' => trim((string) $data['email']),
            'phone' => filled($data['phone'] ?? null) ? trim((string) $data['phone']) : null,
            'subject' => trim((string) $data['subject']),
            'message' => trim((string) $data['message']),
            'is_read' => false,
        ]);

        try {
            $mailer->contactMessage($message);
        } catch (Throwable $e) {
            Log::warning('تعذّر إرسال إشعار بريد رسالة التواصل: ' . $e->getMessage(), ['contact_message_id' => $message->id]);
        }

        try {
            $notifier->adminContactMessage($message);
        } catch (Throwable $e) {
            Log::warning('تعذّر إرسال إشعار واتساب رسالة التواصل: ' . $e->getMessage(), ['contact_message_id' => $message->id]);
        }

        return $this->successRedirect();
    }

    private function successRedirect(): RedirectResponse
    {
        return redirect()
            ->to(route('pages.show', 'contact'))
            ->withFragment('contact-form')
            ->with('success', 'تم إرسال رسالتك بنجاح! سنتواصل معك في أقرب وقت ممكن.');
    }
}
