<?php

namespace App\Mail;

use App\Models\EmailTemplate;
use App\Models\GiftCard;
use App\Models\MailSetting;
use App\Services\EmailTemplateRenderer;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class GiftCardMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public GiftCard $giftCard)
    {
    }

    public function envelope(): Envelope
    {
        $template = EmailTemplate::for('gift_card');

        return new Envelope(
            subject: EmailTemplateRenderer::plain($template->subject, $this->variables()),
        );
    }

    public function content(): Content
    {
        $template = EmailTemplate::for('gift_card');

        return new Content(
            view: 'emails.gift-card',
            with: [
                'mailTitle' => EmailTemplateRenderer::plain($template->subject, $this->variables()),
                'preheader' => EmailTemplateRenderer::plain($template->intro, $this->variables()),
                'template' => $template,
                'variables' => $this->variables(),
                'branding' => MailSetting::branding(),
                'giftCard' => $this->giftCard,
            ],
        );
    }

    public function attachments(): array
    {
        return [];
    }

    /**
     * @return array<string, mixed>
     */
    private function variables(): array
    {
        $expires = $this->giftCard->expires_at?->format('Y-m-d') ?? 'بدون تاريخ انتهاء';

        return [
            'name' => $this->giftCard->recipient_name ?: 'عزيزنا العميل',
            'sender_name' => $this->giftCard->sender_name ?: 'متجرنا',
            'code' => $this->giftCard->code,
            'amount' => number_format((float) $this->giftCard->initial_balance, 0) . ' د.ع',
            'message' => filled($this->giftCard->message) ? $this->giftCard->message : 'بدون رسالة إضافية',
            'expires_at' => $expires,
            'store_name' => MailSetting::branding()['store_name'],
        ];
    }
}
