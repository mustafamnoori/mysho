@extends('emails.layout')

@php
    $render = fn (?string $text) => \App\Services\EmailTemplateRenderer::html($text, $variables);
    $plain = fn (?string $text) => \App\Services\EmailTemplateRenderer::plain($text, $variables);
@endphp

@section('content')
    <h1 style="margin:0 0 14px;font-size:22px;font-weight:800;color:#111827;">{{ $plain($template->heading) }}</h1>

    @if (filled($template->intro))
        <p style="margin:0 0 18px;">{!! $render($template->intro) !!}</p>
    @endif

    {{-- بطاقة الهدايا --}}
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="margin:0 0 22px;background:linear-gradient(135deg,#fff1f2,#fdf2f8);border:1px solid #fecdd3;border-radius:14px;">
        <tr>
            <td style="padding:22px 20px;">
                <p style="margin:0 0 6px;font-size:12px;font-weight:700;color:#9f1239;">بطاقة هدايا من {{ $variables['store_name'] }}</p>
                <p style="margin:0 0 14px;font-size:30px;font-weight:800;color:#be123c;">{{ $variables['amount'] }}</p>

                <p style="margin:0 0 6px;font-size:12px;color:#6b7280;">كود البطاقة</p>
                <p dir="ltr" style="margin:0 0 14px;display:inline-block;background-color:#ffffff;border:1px dashed #f43f5e;border-radius:10px;padding:10px 16px;font-family:Consolas,Menlo,monospace;font-size:18px;font-weight:800;letter-spacing:1px;color:#111827;">{{ $giftCard->code }}</p>

                <p style="margin:0 0 4px;font-size:13px;color:#4b5563;">
                    <strong>من:</strong> {{ $giftCard->sender_name ?: 'متجرنا' }}
                    <span style="color:#d1d5db;">&nbsp;|&nbsp;</span>
                    <strong>إلى:</strong> {{ $giftCard->recipient_name ?: 'عزيزنا العميل' }}
                </p>
                <p style="margin:0;font-size:13px;color:#4b5563;">
                    <strong>صالحة حتى:</strong> {{ $variables['expires_at'] }}
                </p>

                @if (filled($giftCard->message))
                    <p style="margin:14px 0 0;padding:12px 14px;background-color:#ffffff;border-radius:10px;font-size:14px;line-height:1.9;color:#374151;">
                        «{{ $giftCard->message }}»
                    </p>
                @endif
            </td>
        </tr>
    </table>

    @if (filled($template->body))
        <p style="margin:0 0 18px;">{!! $render($template->body) !!}</p>
    @endif

    @if (filled($template->cta_label))
        <p style="margin:0 0 22px;text-align:center;">
            <a href="{{ route('products.index') }}"
               style="display:inline-block;background-color:{{ $branding['brand_color'] ?? '#ff3351' }};color:#ffffff;text-decoration:none;padding:12px 32px;border-radius:999px;font-weight:700;font-size:15px;">
                {{ $plain($template->cta_label) }}
            </a>
        </p>
    @endif

    @if (filled($template->footer_note))
        <p style="margin:0;color:#6b7280;font-size:13px;line-height:1.9;">{!! $render($template->footer_note) !!}</p>
    @endif
@endsection
