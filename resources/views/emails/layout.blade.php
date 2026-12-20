@php
    $brand = $branding ?? [];
    $brandName = $brand['store_name'] ?? 'متجري';
    $brandColor = $brand['brand_color'] ?? '#ff3351';
    $brandFooter = $brand['footer_text'] ?? ('هذا بريد آلي من ' . $brandName . ' — يرجى عدم الرد عليه.');
    $supportEmail = $brand['support_email'] ?? null;
@endphp
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="color-scheme" content="light">
    <meta name="supported-color-schemes" content="light">
    <title>{{ $mailTitle ?? $brandName }}</title>
</head>
<body style="margin:0;padding:0;background-color:#f4f4f5;font-family:'Segoe UI',Tahoma,Arial,sans-serif;direction:rtl;text-align:right;color:#1f2937;">
    <div style="display:none;max-height:0;overflow:hidden;opacity:0;color:transparent;">{{ $preheader ?? '' }}</div>

    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="background-color:#f4f4f5;">
        <tr>
            <td align="center" style="padding:24px 12px;">
                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="max-width:600px;background-color:#ffffff;border:1px solid #e5e7eb;border-radius:14px;overflow:hidden;">

                    {{-- ترويسة المتجر --}}
                    <tr>
                        <td align="center" style="background-color:{{ $brandColor }};padding:20px 24px;">
                            <a href="{{ route('products.index') }}" style="display:inline-block;color:#ffffff;text-decoration:none;font-size:22px;font-weight:800;letter-spacing:2px;">{{ $brandName }}</a>
                        </td>
                    </tr>

                    {{-- محتوى الرسالة --}}
                    <tr>
                        <td style="padding:28px 24px;font-size:15px;line-height:1.9;">
                            @yield('content')
                        </td>
                    </tr>

                    {{-- التذييل --}}
                    <tr>
                        <td align="center" style="background-color:#fafafa;border-top:1px solid #eeeeee;padding:18px 24px;color:#6b7280;font-size:12px;line-height:1.8;">
                            <p style="margin:0 0 4px;">{{ $brandFooter }}</p>
                            @if ($supportEmail)
                                <p style="margin:0 0 4px;">للتواصل: <a href="mailto:{{ $supportEmail }}" style="color:{{ $brandColor }};text-decoration:none;">{{ $supportEmail }}</a></p>
                            @endif
                            <p style="margin:0;">© {{ date('Y') }} {{ $brandName }}. جميع الحقوق محفوظة.</p>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
