<?php

namespace App\Services\Reports;

use OpenSpout\Common\Entity\Row;
use OpenSpout\Common\Entity\Style\Border;
use OpenSpout\Common\Entity\Style\BorderName;
use OpenSpout\Common\Entity\Style\BorderPart;
use OpenSpout\Common\Entity\Style\BorderStyle;
use OpenSpout\Common\Entity\Style\BorderWidth;
use OpenSpout\Common\Entity\Style\CellAlignment;
use OpenSpout\Common\Entity\Style\CellVerticalAlignment;
use OpenSpout\Common\Entity\Style\Color;
use OpenSpout\Common\Entity\Style\Style;
use OpenSpout\Writer\XLSX\Entity\SheetView;
use OpenSpout\Writer\XLSX\Options;
use OpenSpout\Writer\XLSX\Writer;

/**
 * يبني ملف Excel (xlsx) من أي تقرير يرث Report، بأرقام حقيقية قابلة للجمع
 * وتنسيق عربي من اليمين لليسار.
 */
class XlsxReportWriter
{
    public function make(Report $report, array $filters = []): string
    {
        $columns = $report->columns();
        $rows = $report->rows($filters);
        $totals = $report->totals($filters);
        $meta = $report->meta($filters);

        $tempDir = storage_path('framework/cache/reports');
        if (! is_dir($tempDir)) {
            mkdir($tempDir, 0775, true);
        }

        $path = $tempDir . DIRECTORY_SEPARATOR . 'report_xlsx_' . bin2hex(random_bytes(10)) . '.xlsx';

        try {
            $writer = new Writer(new Options(
                FALLBACK_STYLE: new Style(fontName: 'Arial', fontSize: 11),
                tempFolder: $tempDir,
            ));
            $writer->openToFile($path);

            $sheet = $writer->getCurrentSheet();
            $sheet->setName(mb_substr($report->sheetName(), 0, 31));
            // ورقة عربية من اليمين لليسار مع تثبيت صفوف العنوان والترويسة (freezeRow=5 يثبّت الصفوف 1..4)
            $sheet->setSheetView(new SheetView(rightToLeft: true, freezeRow: 5));

            foreach ($columns as $index => $column) {
                $sheet->setColumnWidth((float) $column['width'], $index + 1);
            }

            // عنوان التقرير
            $writer->addRow(Row::fromValuesWithStyles(
                [$report->title()],
                [new Style(
                    fontBold: true,
                    fontSize: 15,
                    fontColor: '111827',
                    fontName: 'Arial',
                    cellAlignment: CellAlignment::RIGHT,
                )],
                detectFormulas: false,
            ));

            // تاريخ التصدير والفلاتر
            $subtitle = 'تاريخ التصدير: ' . now()->format('Y-m-d H:i');
            if ($meta !== []) {
                $subtitle .= ' | ' . implode(' | ', $meta);
            }

            $writer->addRow(Row::fromValuesWithStyles(
                [$subtitle],
                [new Style(
                    fontSize: 10,
                    fontColor: '6B7280',
                    fontName: 'Arial',
                    cellAlignment: CellAlignment::RIGHT,
                )],
                detectFormulas: false,
            ));

            // سطر فارغ فاصل
            $writer->addRow(Row::fromValues([]));

            // صف العناوين
            $headerStyle = new Style(
                fontBold: true,
                fontSize: 11,
                fontColor: Color::WHITE,
                fontName: 'Arial',
                cellAlignment: CellAlignment::RIGHT,
                cellVerticalAlignment: CellVerticalAlignment::CENTER,
                shouldWrapText: true,
                border: $this->border('374151'),
                backgroundColor: '111827',
            );

            $writer->addRow(Row::fromValuesWithStyle(
                array_column($columns, 'label'),
                $headerStyle,
                detectFormulas: false,
            ));

            // أنماط أعمدة البيانات
            $border = $this->border('E5E7EB');
            $columnStyles = [];

            foreach ($columns as $index => $column) {
                $columnStyles[$index] = new Style(
                    fontSize: 11,
                    fontName: 'Arial',
                    cellAlignment: CellAlignment::RIGHT,
                    cellVerticalAlignment: CellVerticalAlignment::CENTER,
                    shouldWrapText: $column['type'] === 'text',
                    border: $border,
                    format: $this->numberFormat($column['type']),
                );
            }

            $keys = array_column($columns, 'key');

            foreach ($rows as $row) {
                $values = [];

                foreach ($keys as $key) {
                    $value = $row[$key] ?? null;

                    // الخلايا النصية الفارغة تُترك فارغة، والأرقام تبقى أرقاماً حقيقية
                    $values[] = $value === '—' ? null : $value;
                }

                $writer->addRow(Row::fromValuesWithStyles($values, $columnStyles, detectFormulas: false));
            }

            // صف الإجماليات
            if ($totals !== []) {
                $values = [];

                foreach ($keys as $index => $key) {
                    if ($key === $keys[0]) {
                        $values[] = 'الإجمالي';
                    } else {
                        $values[] = $totals[$key] ?? null;
                    }
                }

                $totalStyles = [];

                foreach ($columns as $index => $column) {
                    $isNumeric = $this->numberFormat($column['type']) !== null;

                    $totalStyles[$index] = new Style(
                        fontBold: true,
                        fontSize: 11,
                        fontName: 'Arial',
                        cellAlignment: CellAlignment::RIGHT,
                        cellVerticalAlignment: CellVerticalAlignment::CENTER,
                        border: $border,
                        backgroundColor: 'F3F4F6',
                        format: $isNumeric && isset($totals[$column['key']]) ? $this->numberFormat($column['type']) : null,
                    );
                }

                $writer->addRow(Row::fromValuesWithStyles($values, $totalStyles, detectFormulas: false));
            }

            $writer->close();

            $contents = file_get_contents($path);

            if ($contents === false) {
                throw new \RuntimeException('تعذّر قراءة ملف Excel بعد إنشائه.');
            }

            return $contents;
        } finally {
            if (is_file($path)) {
                @unlink($path);
            }
        }
    }

    private function numberFormat(string $type): ?string
    {
        return match ($type) {
            'money' => '#,##0',
            'int' => '0',
            'rating' => '0.0',
            default => null,
        };
    }

    private function border(string $color): Border
    {
        return new Border(
            new BorderPart(BorderName::LEFT, $color, BorderWidth::THIN, BorderStyle::SOLID),
            new BorderPart(BorderName::RIGHT, $color, BorderWidth::THIN, BorderStyle::SOLID),
            new BorderPart(BorderName::TOP, $color, BorderWidth::THIN, BorderStyle::SOLID),
            new BorderPart(BorderName::BOTTOM, $color, BorderWidth::THIN, BorderStyle::SOLID),
        );
    }
}
