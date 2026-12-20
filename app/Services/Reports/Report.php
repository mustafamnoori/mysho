<?php

namespace App\Services\Reports;

/**
 * عقد موحّد لأي تقرير قابل للتصدير إلى Excel أو PDF.
 */
abstract class Report
{
    /**
     * @return array<int, array{key: string, label: string, type: 'text'|'money'|'int'|'rating', width: int}>
     */
    abstract public function columns(): array;

    /**
     * @param array<string, mixed> $filters
     * @return array<int, array<string, mixed>>
     */
    abstract public function rows(array $filters = []): array;

    /**
     * صف الإجماليات: مفتاح العمود => المجموع.
     *
     * @param array<string, mixed> $filters
     * @return array<string, int|float>
     */
    public function totals(array $filters = []): array
    {
        return [];
    }

    /**
     * وصف الفلاتر المطبّقة لطباعتها في رأس التقرير.
     *
     * @param array<string, mixed> $filters
     * @return array<int, string>
     */
    public function meta(array $filters = []): array
    {
        return [];
    }

    abstract public function title(): string;

    /**
     * اسم ورقة العمل في ملف Excel (31 حرفاً كحد أقصى).
     */
    abstract public function sheetName(): string;

    /**
     * اسم الملف بدون الامتداد.
     */
    abstract public function fileName(): string;

    /**
     * اتجاه الصفحة في PDF: 'L' أفقي أو 'P' طولي.
     */
    abstract public function orientation(): string;
}
