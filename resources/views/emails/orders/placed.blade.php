@extends('emails.layout')

@php
    $render = fn (?string $text) => \App\Services\EmailTemplateRenderer::html($text, $variables);
    $plain = fn (?string $text) => \App\Services\EmailTemplateRenderer::plain($text, $variables);
    $subtotalLabel = $template->subtotal_label ?: 'المجموع الفرعي';
    $shippingLabel = $template->shipping_label ?: 'الشحن';
    $totalLabel = $template->total_label ?: 'الإجمالي';
@endphp

@section('content')
    <h1 style="margin:0 0 14px;font-size:20px;font-weight:800;color:#111827;">{{ $plain($template->heading) }}</h1>

    @if (filled($template->intro))
        <p style="margin:0 0 18px;">{!! $render($template->intro) !!}</p>
    @endif

    {{-- ملخص الطلب --}}
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="margin:0 0 22px;background-color:#fafafa;border:1px solid #f0f0f0;border-radius:10px;">
        <tr>
            <td style="padding:14px 18px;font-size:14px;line-height:2;">
                <strong>رقم الطلب:</strong> {{ $order->order_number }}<br>
                <strong>التاريخ:</strong> {{ $order->created_at?->format('Y/m/d — H:i') }}<br>
                <strong>طريقة الدفع:</strong> {{ $order->payment_method ?: 'الدفع عند الاستلام' }}
            </td>
        </tr>
    </table>

    @if ($template->show_items)
        {{-- المنتجات --}}
        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="margin:0 0 8px;border-collapse:collapse;font-size:14px;">
            <thead>
                <tr>
                    <th align="right" style="padding:10px 8px;border-bottom:2px solid #eeeeee;color:#6b7280;font-weight:700;">المنتج</th>
                    <th align="center" style="padding:10px 8px;border-bottom:2px solid #eeeeee;color:#6b7280;font-weight:700;width:60px;">الكمية</th>
                    <th align="left" style="padding:10px 8px;border-bottom:2px solid #eeeeee;color:#6b7280;font-weight:700;width:110px;">الإجمالي</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($order->items as $item)
                    <tr>
                        <td align="right" style="padding:12px 8px;border-bottom:1px solid #f3f4f6;">
                            {{ $item->product?->name ?? 'منتج' }}
                            @if ($item->variant_label)
                                <br><span style="color:#6b7280;font-size:12px;">{{ $item->variant_label }}</span>
                            @endif
                        </td>
                        <td align="center" style="padding:12px 8px;border-bottom:1px solid #f3f4f6;">{{ $item->quantity }}</td>
                        <td align="left" style="padding:12px 8px;border-bottom:1px solid #f3f4f6;">{{ number_format((float) $item->price * (int) $item->quantity, 0) }} د.ع</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif

    {{-- المجاميع --}}
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="margin:0 0 22px;font-size:14px;">
        <tr>
            <td align="right" style="padding:6px 8px;color:#6b7280;">{{ $subtotalLabel }}</td>
            <td align="left" style="padding:6px 8px;">{{ number_format($subtotal, 0) }} د.ع</td>
        </tr>
        @if ($discount > 0)
            <tr>
                <td align="right" style="padding:6px 8px;color:#6b7280;">الخصم{{ $order->coupon_code ? ' (' . $order->coupon_code . ')' : '' }}</td>
                <td align="left" style="padding:6px 8px;color:#15803d;">- {{ number_format($discount, 0) }} د.ع</td>
            </tr>
        @endif
        <tr>
            <td align="right" style="padding:6px 8px;color:#6b7280;">{{ $shippingLabel }}</td>
            <td align="left" style="padding:6px 8px;">{{ number_format($shipping, 0) }} د.ع</td>
        </tr>
        <tr>
            <td align="right" style="padding:10px 8px;border-top:2px solid #eeeeee;font-weight:800;font-size:16px;">{{ $totalLabel }}</td>
            <td align="left" style="padding:10px 8px;border-top:2px solid #eeeeee;font-weight:800;font-size:16px;color:{{ $branding['brand_color'] ?? '#ff3351' }};">{{ number_format((float) $order->total, 0) }} د.ع</td>
        </tr>
    </table>

    @if ($template->show_address)
        {{-- عنوان التوصيل --}}
        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="margin:0 0 24px;background-color:#fafafa;border:1px solid #f0f0f0;border-radius:10px;">
            <tr>
                <td style="padding:14px 18px;font-size:14px;line-height:2;">
                    <strong>عنوان التوصيل</strong><br>
                    {{ $order->shipping_address['name'] ?? '' }}
                    @if (! empty($order->shipping_address['phone']))
                        — {{ $order->shipping_address['phone'] }}
                    @endif
                    <br>
                    {{ $order->shipping_address['city'] ?? '' }}
                    @if (! empty($order->shipping_address['address']))
                        — {{ $order->shipping_address['address'] }}
                    @endif
                </td>
            </tr>
        </table>
    @endif

    @if (filled($template->body))
        <p style="margin:0 0 18px;">{!! $render($template->body) !!}</p>
    @endif

    <p style="margin:0;text-align:center;">
        @if (filled($template->cta_label))
            <a href="{{ $variables['track_url'] }}"
               style="display:inline-block;background-color:{{ $branding['brand_color'] ?? '#ff3351' }};color:#ffffff;text-decoration:none;padding:12px 28px;border-radius:999px;font-weight:700;font-size:14px;margin:0 4px 8px;">
                {{ $plain($template->cta_label) }}
            </a>
        @endif
        <a href="{{ route('orders.invoice', $order) }}"
           style="display:inline-block;background-color:#ffffff;color:{{ $branding['brand_color'] ?? '#ff3351' }};border:1px solid {{ $branding['brand_color'] ?? '#ff3351' }};text-decoration:none;padding:11px 26px;border-radius:999px;font-weight:700;font-size:14px;margin:0 4px 8px;">
            عرض الفاتورة
        </a>
    </p>

    @if (filled($template->footer_note))
        <p style="margin:14px 0 0;color:#6b7280;font-size:13px;text-align:center;">{!! $render($template->footer_note) !!}</p>
    @endif
@endsection
