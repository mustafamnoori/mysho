@extends('emails.layout')

@php
    $render = fn (?string $text) => \App\Services\EmailTemplateRenderer::html($text, $variables);
    $plain = fn (?string $text) => \App\Services\EmailTemplateRenderer::plain($text, $variables);
@endphp

@section('content')
    <h1 style="margin:0 0 14px;font-size:20px;font-weight:800;color:#111827;">{{ $plain($template->heading) }}</h1>

    @if (filled($template->intro))
        <p style="margin:0 0 16px;">{!! $render($template->intro) !!}</p>
    @endif

    @if (filled($template->body))
        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="margin:0 0 22px;background-color:#fafafa;border:1px solid #f0f0f0;border-radius:10px;">
            <tr>
                <td style="padding:16px 18px;color:#374151;line-height:2;">
                    {!! $render($template->body) !!}
                </td>
            </tr>
        </table>
    @endif

    @if (filled($template->cta_label) && filled($contactMessage->id))
        <p style="margin:0 0 24px;text-align:center;">
            <a href="{{ route('admin.messages.show', $contactMessage) }}"
               style="display:inline-block;background-color:{{ $branding['brand_color'] ?? '#ff3351' }};color:#ffffff;text-decoration:none;padding:12px 32px;border-radius:999px;font-weight:700;font-size:15px;">
                {{ $plain($template->cta_label) }}
            </a>
        </p>
    @endif

    @if (filled($template->footer_note))
        <p style="margin:0;color:#6b7280;font-size:13px;">{!! $render($template->footer_note) !!}</p>
    @endif
@endsection
