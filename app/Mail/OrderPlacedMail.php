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

class OrderPlacedMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public Order $order)
    {
    }

    public function envelope(): Envelope
    {
        $template = EmailTemplate::for('order_placed');

        return new Envelope(
            subject: EmailTemplateRenderer::plain($template->subject, $this->variables()),
        );
    }

    public function content(): Content
    {
        $order = $this->order->loadMissing('items.product', 'user');
        $template = EmailTemplate::for('order_placed');

        $subtotal = (float) $order->items->sum(
            fn ($item) => (float) $item->price * (int) $item->quantity
        );
        $shipping = (float) ($order->shipping_cost ?? 0);
        $discount = max(0, round($subtotal + $shipping - (float) $order->total, 2));

        return new Content(
            view: 'emails.orders.placed',
            with: [
                'mailTitle' => EmailTemplateRenderer::plain($template->subject, $this->variables()),
                'preheader' => EmailTemplateRenderer::plain($template->intro, $this->variables()),
                'template' => $template,
                'variables' => $this->variables(),
                'branding' => MailSetting::branding(),
                'order' => $order,
                'subtotal' => $subtotal,
                'shipping' => $shipping,
                'discount' => $discount,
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
            'name' => $this->order->shipping_address['name'] ?? $this->order->user?->name ?? 'عزيزنا العميل',
            'order_number' => $this->order->order_number,
            'total' => number_format((float) $this->order->total, 0) . ' د.ع',
            'track_url' => route('customer.orders.track', $this->order->id),
            'store_name' => MailSetting::branding()['store_name'],
        ];
    }
}
