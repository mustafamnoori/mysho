<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="utf-8">
    <title>{{ $title }}</title>
    <style>
        body {
            font-family: xbriyaz, sans-serif;
            direction: rtl;
            color: #111827;
            font-size: 9.5pt;
        }

        .report-title {
            font-size: 17pt;
            font-weight: bold;
            margin: 0 0 5px 0;
            color: #111827;
        }

        .report-info {
            margin-bottom: 12px;
            padding-bottom: 8px;
            border-bottom: 1px solid #e5e7eb;
            font-size: 9pt;
            color: #4b5563;
        }

        .meta-line {
            margin-bottom: 3px;
        }

        table.data {
            width: 100%;
            border-collapse: collapse;
        }

        table.data th {
            background: #111827;
            color: #ffffff;
            font-size: 9pt;
            font-weight: bold;
            padding: 6px 5px;
            text-align: right;
            border: 1px solid #111827;
            vertical-align: middle;
        }

        table.data td {
            font-size: 9pt;
            padding: 5px;
            text-align: right;
            border: 1px solid #d1d5db;
            vertical-align: middle;
        }

        table.data tr {
            page-break-inside: avoid;
        }

        table.data tfoot td {
            background: #f3f4f6;
            font-weight: bold;
            border: 1px solid #9ca3af;
        }

        .empty {
            text-align: center;
            padding: 18px;
            color: #6b7280;
        }
    </style>
</head>
<body>
    <h1 class="report-title">{{ $title }}</h1>

    <div class="report-info">
        <div class="meta-line">المتجر: {{ $storeName }} | تاريخ التصدير: {{ $generatedAt->format('Y-m-d H:i') }}</div>
        <div class="meta-line">
            عدد السجلات: {{ number_format(count($rows)) }}@if($meta !== []) | {{ implode(' | ', $meta) }}@endif
        </div>
    </div>

    <table class="data">
        <thead>
            <tr>
                @foreach($columns as $column)
                    <th>{{ $column['label'] }}</th>
                @endforeach
            </tr>
        </thead>
        <tbody>
            @forelse($rows as $row)
                <tr>
                    @foreach($columns as $column)
                        @php $value = $row[$column['key']] ?? null; @endphp
                        <td>
                            @if($value === null || $value === '')
                                —
                            @elseif($column['type'] === 'money')
                                {{ number_format((float) $value, 0) }} د.ع
                            @elseif($column['type'] === 'int')
                                {{ number_format((int) $value) }}
                            @elseif($column['type'] === 'rating')
                                {{ number_format((float) $value, 1) }}
                            @else
                                {{ $value }}
                            @endif
                        </td>
                    @endforeach
                </tr>
            @empty
                <tr>
                    <td colspan="{{ count($columns) }}" class="empty">لا توجد بيانات للتصدير.</td>
                </tr>
            @endforelse
        </tbody>
        @if($rows !== [] && $totals !== [])
            <tfoot>
                <tr>
                    @foreach($columns as $index => $column)
                        <td>
                            @if($index === 0)
                                الإجمالي
                            @elseif(isset($totals[$column['key']]))
                                @if($column['type'] === 'money')
                                    {{ number_format((float) $totals[$column['key']], 0) }} د.ع
                                @else
                                    {{ number_format((int) $totals[$column['key']]) }}
                                @endif
                            @else
                                —
                            @endif
                        </td>
                    @endforeach
                </tr>
            </tfoot>
        @endif
    </table>
</body>
</html>
