@extends('emails.layout')

@section('content')
    <h1 style="margin:0 0 14px;font-size:20px;font-weight:800;color:#111827;">إعدادات البريد تعمل بنجاح ✅</h1>

    <p style="margin:0 0 18px;">
        هذه رسالة تجريبية أُرسلت من لوحة إدارة {{ $branding['store_name'] ?? 'متجري' }} للتأكد من صحة إعدادات الإرسال.
        إذا وصلتك هذه الرسالة، فكل إشعارات المتجر ستعمل بشكل سليم.
    </p>

    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="margin:0 0 18px;background-color:#fafafa;border:1px solid #f0f0f0;border-radius:10px;">
        <tr>
            <td style="padding:14px 18px;font-size:14px;line-height:2;">
                <strong>طريقة الإرسال:</strong> {{ $mailer }}<br>
                <strong>بريد المرسل:</strong> {{ $fromAddress }}<br>
                <strong>وقت الإرسال:</strong> {{ $sentAt }}
            </td>
        </tr>
    </table>

    <p style="margin:0;color:#6b7280;font-size:13px;">
        لا تحتاج إلى أي إجراء. يمكنك إرسال رسالة تجريبية أخرى في أي وقت من صفحة «البريد الإلكتروني».
    </p>
@endsection
