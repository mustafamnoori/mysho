<?php

namespace App\Mail;

use App\Models\ContactMessage;
use App\Models\EmailTemplate;
use App\Models\MailSetting;
use App\Services\EmailTemplateRenderer;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class ContactMessageMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public ContactMessage $contactMessage)
    {
    }

    public function envelope(): Envelope
    {
        $template = EmailTemplate::for('contact_message');
        $replyTo = [];

        if (filter_var($this->contactMessage->email, FILTER_VALIDATE_EMAIL)) {
            $replyTo[] = new Address(
                $this->contactMessage->email,
                $this->contactMessage->name ?: null,
            );
        }

        return new Envelope(
            subject: EmailTemplateRenderer::plain($template->subject, $this->variables()),
            replyTo: $replyTo,
        );
    }

    public function content(): Content
    {
        $template = EmailTemplate::for('contact_message');
        $variables = $this->variables();

        return new Content(
            view: 'emails.contact-message',
            with: [
                'mailTitle' => EmailTemplateRenderer::plain($template->subject, $variables),
                'preheader' => EmailTemplateRenderer::plain($template->intro, $variables),
                'template' => $template,
                'variables' => $variables,
                'branding' => MailSetting::branding(),
                'contactMessage' => $this->contactMessage,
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
        return [
            'name' => $this->contactMessage->name,
            'email' => $this->contactMessage->email,
            'phone' => $this->contactMessage->phone ?: '—',
            'subject' => $this->contactMessage->subject,
            'message' => $this->contactMessage->message,
            'store_name' => MailSetting::branding()['store_name'],
        ];
    }
}
