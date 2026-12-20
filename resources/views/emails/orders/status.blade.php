@extends('emails.layout')

@php
    $render = fn (?string $text) => \App\Services\EmailTemplateRenderer::html($text, $variables);
    $plain = fn (?string $text) => \App\Services\EmailTemplateRenderer::plain($text, $variables);
@endphp

@section('content')
    <h1 style="margin:0 0 14px;font-size:20px;font-weight:800;color:#111827;">{{ $plain($template->heading) }}</h1>

    @if (filled($template->intro))
        <p style="margin:0 0 18px;">{!! $render($template->intro) !!}</p>
    @endif

    <p style="margin:0 0 20px;text-align:center;">
        <span style="display:inline-block;background-color:{{ $colors['bg'] }};color:{{ $colors['text'] }};padding:9px 24px;border-radius:999px;font-weight:800;font-size:15px;">
            {{ $newLabel }}
        </span>
    </p>

    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="margin:0 0 20px;background-color:#fafafa;border:1px solid #f0f0f0;border-radius:10px;">
        <tr>
            <td style="padding:14px 18px;font-size:14px;line-height:2;">
                <strong>الحالة السابقة:</strong> {{ $oldLabel }}<br>
                <strong>الحالة الحالية:</strong> {{ $newLabel }}
                @if ($order->status === 'shipped' && ! empty($order->shipping_address['city']))
                    <br><strong>مدينة التوصيل:</strong> {{ $order->shipping_address['city'] }}
                @endif
            </td>
        </tr>
    </table>

    @if (filled($template->body))
        <p style="margin:0 0 18px;">{!! $render($template->body) !!}</p>
    @endif

    @if ($note)
        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="margin:0 0 22px;background-color:#fff5f7;border-right:3px solid {{ $branding['brand_color'] ?? '#ff3351' }};border-radius:6px;">
            <tr>
                <td style="padding:12px 16px;font-size:14px;line-height:1.9;">
                    <strong>ملاحظة من فريق المتجر:</strong><br>
                    {{ $note }}
                </td>
            </tr>
        </table>
    @endif

    @if (filled($template->cta_label))
        <p style="margin:0 0 8px;text-align:center;">
            <a href="{{ $variables['track_url'] }}"
               style="display:inline-block;background-color:{{ $branding['brand_color'] ?? '#ff3351' }};color:#ffffff;text-decoration:none;padding:12px 30px;border-radius:999px;font-weight:700;font-size:14px;">
                {{ $plain($template->cta_label) }}
            </a>
        </p>
    @endif

    @if (filled($template->footer_note))
        <p style="margin:16px 0 0;color:#6b7280;font-size:13px;text-align:center;">{!! $render($template->footer_note) !!}</p>
    @endif
@endsection
