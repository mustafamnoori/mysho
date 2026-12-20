<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>معاينة: {{ $definition['label'] }} | واتساب</title>
    <style>
        * { box-sizing: border-box; }
        body {
            margin: 0;
            padding: 24px 12px;
            background: #ece5dd;
            font-family: 'Segoe UI', Tahoma, Arial, sans-serif;
            color: #111b21;
            display: flex;
            justify-content: center;
        }
        .phone {
            width: 100%;
            max-width: 430px;
            background: #efeae2;
            border-radius: 22px;
            overflow: hidden;
            box-shadow: 0 18px 40px rgba(0, 0, 0, .18);
            border: 1px solid #d1d7db;
        }
        .top {
            background: #075e54;
            color: #fff;
            padding: 14px 18px;
            display: flex;
            align-items: center;
            gap: 12px;
        }
        .avatar {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: #25d366;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 800;
            font-size: 18px;
        }
        .top h1 { margin: 0; font-size: 15px; font-weight: 700; }
        .top p { margin: 2px 0 0; font-size: 11px; opacity: .85; }
        .chat {
            padding: 18px 14px 26px;
            min-height: 260px;
            background-image: radial-gradient(rgba(0,0,0,.04) 1px, transparent 1px);
            background-size: 16px 16px;
        }
        .bubble {
            position: relative;
            background: #d9fdd3;
            border-radius: 12px 12px 2px 12px;
            padding: 10px 12px 20px;
            max-width: 92%;
            margin-right: auto;
            margin-left: 0;
            box-shadow: 0 1px 1px rgba(0,0,0,.08);
            font-size: 14px;
            line-height: 1.9;
            white-space: pre-wrap;
            word-break: break-word;
        }
        .time {
            position: absolute;
            bottom: 6px;
            left: 12px;
            font-size: 10px;
            color: #667781;
            direction: ltr;
        }
        .meta {
            max-width: 430px;
            margin: 14px auto 0;
            background: #fff;
            border: 1px solid #e5e7eb;
            border-radius: 14px;
            padding: 14px 18px;
            font-size: 12px;
            line-height: 1.9;
            color: #4b5563;
        }
        .meta strong { color: #111827; }
        .tag {
            display: inline-block;
            background: #f3f4f6;
            border-radius: 999px;
            padding: 2px 10px;
            font-size: 11px;
            font-family: monospace;
            direction: ltr;
        }
        .note {
            max-width: 430px;
            margin: 12px auto 0;
            text-align: center;
            font-size: 11px;
            color: #6b7280;
        }
    </style>
</head>
<body>
    <div>
        <div class="phone">
            <div class="top">
                <div class="avatar">م</div>
                <div>
                    <h1>متجرك على واتساب</h1>
                    <p>رسالة {{ $definition['audience'] === 'admin' ? 'إدارية' : 'للعميل' }} — معاينة تقريبية</p>
                </div>
            </div>

            <div class="chat">
                <div class="bubble">{{ $body }}<span class="time">{{ now()->format('H:i') }}</span></div>
            </div>
        </div>

        <div class="meta">
            <p style="margin:0 0 8px;"><strong>{{ $definition['label'] }}</strong></p>
            <p style="margin:0 0 4px;">قالب Meta: <span class="tag">{{ $template->template_name }}</span></p>
            <p style="margin:0 0 4px;">اللغة: <span class="tag">{{ $template->language }}</span></p>
            <p style="margin:0;">ترتيب المتغيّرات: <span class="tag">{{ collect($template->params ?: [])->join(', ') }}</span></p>
        </div>

        <p class="note">تظهر المتغيّرات هنا بقيم تجريبية فقط. الرسالة الحقيقية تستخدم بيانات العميل والطلب.</p>
    </div>
</body>
</html>
