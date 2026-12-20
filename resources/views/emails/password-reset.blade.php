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

    @if (filled($template->body))
        <p style="margin:0 0 22px;">{!! $render($template->body) !!}</p>
    @endif

    @if (filled($template->cta_label))
        <p style="margin:0 0 22px;text-align:center;">
            <a href="{{ $resetUrl }}"
               style="display:inline-block;background-color:{{ $branding['brand_color'] ?? '#ff3351' }};color:#ffffff;text-decoration:none;padding:12px 30px;border-radius:999px;font-weight:700;font-size:14px;">
                {{ $plain($template->cta_label) }}
            </a>
        </p>
    @endif

    <p style="margin:0 0 8px;color:#6b7280;font-size:12px;line-height:1.8;direction:ltr;text-align:left;word-break:break-all;">
        {{ $resetUrl }}
    </p>

    @if (filled($template->footer_note))
        <p style="margin:8px 0 0;color:#6b7280;font-size:13px;">{!! $render($template->footer_note) !!}</p>
    @endif
@endsection
