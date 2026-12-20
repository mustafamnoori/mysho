<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Services\Reports\OrdersReport;
use App\Services\Reports\PdfReportWriter;
use App\Services\Reports\ProductsReport;
use App\Services\Reports\Report;
use App\Services\Reports\XlsxReportWriter;
use Illuminate\Http\Request;

class AdminReportController extends Controller
{
    public function index(OrdersReport $ordersReport, ProductsReport $productsReport)
    {
        $orderStats = $ordersReport->stats();
        $productStats = $productsReport->stats();
        $statusLabels = Order::statusLabels();

        return view('admin.reports.index', compact('orderStats', 'productStats', 'statusLabels'));
    }

    /**
     * تصدير الطلبات مع نفس فلاتر صفحة الطلبات (الحالة، غير المقروءة، البحث).
     */
    public function exportOrders(
        Request $request,
        string $format,
        OrdersReport $report,
        XlsxReportWriter $xlsx,
        PdfReportWriter $pdf
    ) {
        $filters = [
            'status' => $request->query('status'),
            'unread' => $request->boolean('unread'),
            'q' => trim((string) $request->query('q', '')),
        ];

        return $this->download($format, $report, $filters, $xlsx, $pdf);
    }

    public function exportProducts(
        Request $request,
        string $format,
        ProductsReport $report,
        XlsxReportWriter $xlsx,
        PdfReportWriter $pdf
    ) {
        return $this->download($format, $report, [], $xlsx, $pdf);
    }

    /**
     * @param array<string, mixed> $filters
     */
    private function download(
        string $format,
        Report $report,
        array $filters,
        XlsxReportWriter $xlsx,
        PdfReportWriter $pdf
    ) {
        abort_unless(in_array($format, ['xlsx', 'pdf'], true), 404);

        if ($format === 'xlsx') {
            $content = $xlsx->make($report, $filters);
            $mime = 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet';
        } else {
            $content = $pdf->make($report, $filters);
            $mime = 'application/pdf';
        }

        $filename = $report->fileName() . '-' . now()->format('Y-m-d') . '.' . $format;

        return response($content, 200, [
            'Content-Type' => $mime,
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
            'Content-Length' => (string) strlen($content),
            'Cache-Control' => 'no-store, no-cache, must-revalidate',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
