<?php

namespace App\Services\Reports;

use App\Models\MailSetting;
use Mpdf\Mpdf;
use Mpdf\Output\Destination;

/**
 * يولّد ملف PDF عربي (RTL) من أي تقرير يرث Report باستخدام mPDF.
 */
class PdfReportWriter
{
    public function make(Report $report, array $filters = []): string
    {
        $title = $report->title();
        $columns = $report->columns();
        $rows = $report->rows($filters);
        $totals = $report->totals($filters);
        $meta = $report->meta($filters);
        $storeName = (string) MailSetting::branding()['store_name'];
        $generatedAt = now();

        $html = view('admin.reports.pdf', compact(
            'title',
            'columns',
            'rows',
            'totals',
            'meta',
            'storeName',
            'generatedAt'
        ))->render();

        $tempDir = storage_path('framework/cache/mpdf');

        if (! is_dir($tempDir)) {
            mkdir($tempDir, 0775, true);
        }

        $mpdf = new Mpdf([
            'mode' => 'utf-8',
            'format' => 'A4',
            'orientation' => $report->orientation(),
            'default_font' => 'xbriyaz',
            'autoScriptToLang' => true,
            'autoLangToFont' => true,
            'useSubstitutions' => true,
            'tempDir' => $tempDir,
            'margin_left' => 10,
            'margin_right' => 10,
            'margin_top' => 21,
            'margin_bottom' => 16,
            'margin_header' => 7,
            'margin_footer' => 6,
        ]);

        $mpdf->SetDirectionality('rtl');
        $mpdf->SetTitle($title);
        $mpdf->SetAuthor($storeName);
        $mpdf->SetCreator($storeName);

        $header = '<div style="font-family:xbriyaz;font-size:9pt;color:#6b7280;border-bottom:1px solid #e5e7eb;padding-bottom:4px;text-align:right;">'
            . e($storeName) . ' — ' . e($title)
            . '</div>';

        $footer = '<div style="font-family:xbriyaz;font-size:8pt;color:#6b7280;text-align:center;">'
            . 'صفحة {PAGENO} من {nbpg}'
            . '</div>';

        $mpdf->SetHTMLHeader($header);
        $mpdf->SetHTMLFooter($footer);
        $mpdf->WriteHTML($html);

        return $mpdf->Output('', Destination::STRING_RETURN);
    }
}
