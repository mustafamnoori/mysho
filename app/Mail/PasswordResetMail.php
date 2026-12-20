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

class PasswordResetMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public User $user,
        public string $resetUrl,
        public int $expires = 60,
    ) {
    }

    public function envelope(): Envelope
    {
        $template = EmailTemplate::for('password_reset');

        return new Envelope(
            subject: EmailTemplateRenderer::plain($template->subject, $this->variables()),
        );
    }

    public function content(): Content
    {
        $template = EmailTemplate::for('password_reset');

        return new Content(
            view: 'emails.password-reset',
            with: [
                'mailTitle' => EmailTemplateRenderer::plain($template->subject, $this->variables()),
                'preheader' => EmailTemplateRenderer::plain($template->intro, $this->variables()),
                'template' => $template,
                'variables' => $this->variables(),
                'branding' => MailSetting::branding(),
                'user' => $this->user,
                'resetUrl' => $this->resetUrl,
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
            'reset_url' => $this->resetUrl,
            'expires' => $this->expires,
            'store_name' => MailSetting::branding()['store_name'],
        ];
    }
}
