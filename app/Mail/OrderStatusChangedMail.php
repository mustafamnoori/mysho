<?php

namespace App\Mail;

use App\Models\EmailTemplate;
use App\Models\MailSetting;
use App\Models\Order;
use App\Services\EmailTemplateRenderer;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class OrderStatusChangedMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public Order $order,
        public string $oldStatus,
        public ?string $note = null,
    ) {
    }

    public function envelope(): Envelope
    {
        $template = $this->template();

        return new Envelope(
            subject: EmailTemplateRenderer::plain($template->subject, $this->variables()),
        );
    }

    public function content(): Content
    {
        $order = $this->order->loadMissing('user');
        $template = $this->template();

        return new Content(
            view: 'emails.orders.status',
            with: [
                'mailTitle' => EmailTemplateRenderer::plain($template->subject, $this->variables()),
                'preheader' => EmailTemplateRenderer::plain($template->intro, $this->variables()),
                'template' => $template,
                'variables' => $this->variables(),
                'branding' => MailSetting::branding(),
                'order' => $order,
                'oldLabel' => $this->statusLabel($this->oldStatus),
                'newLabel' => $this->statusLabel($order->status),
                'colors' => $this->statusColors($order->status),
                'note' => $this->note,
            ],
        );
    }

    public function attachments(): array
    {
        return [];
    }

    private function template(): EmailTemplate
    {
        return EmailTemplate::forStatus($this->order->status)
            ?? EmailTemplate::for('order_status_pending');
    }

    /**
     * @return array<string, mixed>
     */
    private function variables(): array
    {
        return [
            'name' => $this->order->shipping_address['name'] ?? $this->order->user?->name ?? 'عزيزنا العميل',
            'order_number' => $this->order->order_number,
            'status' => $this->statusLabel($this->order->status),
            'note' => $this->note ?? '',
            'track_url' => route('customer.orders.track', $this->order->id),
            'store_name' => MailSetting::branding()['store_name'],
        ];
    }

    private function statusLabel(string $status): string
    {
        return Order::statusLabels()[$status] ?? $status;
    }

    /**
     * ألوان inline لأن عملاء البريد لا يدعمون أصناف Tailwind.
     *
     * @return array{bg: string, text: string}
     */
    private function statusColors(string $status): array
    {
        return match ($status) {
            'pending' => ['bg' => '#fef3c7', 'text' => '#b45309'],
            'paid' => ['bg' => '#dbeafe', 'text' => '#1d4ed8'],
            'shipped' => ['bg' => '#ede9fe', 'text' => '#6d28d9'],
            'delivered' => ['bg' => '#dcfce7', 'text' => '#15803d'],
            'cancelled' => ['bg' => '#fee2e2', 'text' => '#b91c1c'],
            default => ['bg' => '#f3f4f6', 'text' => '#374151'],
        };
    }
}
