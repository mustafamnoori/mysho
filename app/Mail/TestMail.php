<?php

namespace App\Mail;

use App\Models\MailSetting;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class TestMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct()
    {
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'رسالة تجريبية من ' . MailSetting::branding()['store_name'],
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.test',
            with: [
                'mailTitle' => 'رسالة تجريبية',
                'preheader' => 'تأكيد أن إعدادات البريد تعمل بشكل صحيح.',
                'branding' => MailSetting::branding(),
                'mailer' => config('mail.default'),
                'fromAddress' => config('mail.from.address'),
                'sentAt' => now()->format('Y/m/d — H:i'),
            ],
        );
    }

    public function attachments(): array
    {
        return [];
    }
}
