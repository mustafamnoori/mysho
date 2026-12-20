<?php

namespace App\Mail;

use App\Models\EmailTemplate;
use App\Models\MailSetting;
use App\Models\User;
use App\Services\EmailTemplateRenderer;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class WelcomeMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public User $user)
    {
    }

    public function envelope(): Envelope
    {
        $template = EmailTemplate::for('welcome');

        return new Envelope(
            subject: EmailTemplateRenderer::plain($template->subject, $this->variables()),
        );
    }

    public function content(): Content
    {
        $template = EmailTemplate::for('welcome');

        return new Content(
            view: 'emails.welcome',
            with: [
                'mailTitle' => EmailTemplateRenderer::plain($template->subject, $this->variables()),
                'preheader' => EmailTemplateRenderer::plain($template->intro, $this->variables()),
                'template' => $template,
                'variables' => $this->variables(),
                'branding' => MailSetting::branding(),
                'user' => $this->user,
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
            'name' => $this->user->name,
            'store_name' => MailSetting::branding()['store_name'],
        ];
    }
}
