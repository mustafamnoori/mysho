<?php

namespace App\Services\Reports;

use App\Models\Order;
use Illuminate\Database\Eloquent\Builder;

class OrdersReport extends Report
{
    /** @var array<string, array<int, array<string, mixed>>> */
    private array $rowsCache = [];

    public function title(): string
    {
        return 'تقرير الطلبات';
    }

    public function sheetName(): string
    {
        return 'الطلبات';
    }

    public function fileName(): string
    {
        return 'orders-report';
    }

    public function orientation(): string
    {
        return 'L';
    }

    public function columns(): array
    {
        return [
            ['key' => 'order_number', 'label' => 'رقم الطلب', 'type' => 'text', 'width' => 20],
            ['key' => 'customer', 'label' => 'العميل', 'type' => 'text', 'width' => 20],
            ['key' => 'email', 'label' => 'البريد الإلكتروني', 'type' => 'text', 'width' => 26],
            ['key' => 'date', 'label' => 'التاريخ', 'type' => 'text', 'width' => 18],
            ['key' => 'status', 'label' => 'الحالة', 'type' => 'text', 'width' => 13],
            ['key' => 'items', 'label' => 'عدد الأصناف', 'type' => 'int', 'width' => 11],
            ['key' => 'subtotal', 'label' => 'المجموع الفرعي', 'type' => 'money', 'width' => 15],
            ['key' => 'shipping', 'label' => 'التوصيل', 'type' => 'money', 'width' => 12],
            ['key' => 'discount', 'label' => 'الخصم', 'type' => 'money', 'width' => 12],
            ['key' => 'points_discount', 'label' => 'خصم النقاط', 'type' => 'money', 'width' => 13],
            ['key' => 'points_redeemed', 'label' => 'نقاط مستبدلة', 'type' => 'int', 'width' => 13],
            ['key' => 'points_earned', 'label' => 'نقاط مكتسبة', 'type' => 'int', 'width' => 13],
            ['key' => 'total', 'label' => 'الإجمالي', 'type' => 'money', 'width' => 15],
            ['key' => 'coupon', 'label' => 'الكوبون', 'type' => 'text', 'width' => 13],
        ];
    }

    /**
     * نفس منطق تصفية صفحة الطلبات في لوحة التحكم.
     * الفلاتر المدعومة: status, unread, q.
     *
     * @param array<string, mixed> $filters
     */
    public function filteredQuery(array $filters = []): Builder
    {
        $status = $filters['status'] ?? null;
        $unread = (bool) ($filters['unread'] ?? false);
        $search = trim((string) ($filters['q'] ?? ''));

        $query = Order::query()->with(['user', 'items'])->latest('id');

        if (is_string($status) && in_array($status, Order::STATUSES, true)) {
            $query->where('status', $status);
        }

        if ($unread) {
            $query->whereNull('admin_read_at');
        }

        if ($search !== '') {
            $like = '%' . str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $search) . '%';

            $query->where(function ($q) use ($like) {
                $q->where('order_number', 'like', $like)
                    ->orWhere('shipping_address', 'like', $like)
                    ->orWhereHas('user', function ($u) use ($like) {
                        $u->where('name', 'like', $like)->orWhere('email', 'like', $like);
                    });
            });
        }

        return $query;
    }

    public function rows(array $filters = []): array
    {
        $cacheKey = $this->cacheKey($filters);

        if (isset($this->rowsCache[$cacheKey])) {
            return $this->rowsCache[$cacheKey];
        }

        return $this->rowsCache[$cacheKey] = $this->filteredQuery($filters)
            ->get()
            ->map(function (Order $order) {
                $subtotal = (float) $order->items->sum(fn ($item) => (float) $item->price * (int) $item->quantity);
                $shipping = (float) ($order->shipping_cost ?? 0);
                $total = (float) $order->total;
                $discount = max(0, round($subtotal + $shipping - $total, 2));

                return [
                    'order_number' => $order->order_number,
                    'customer' => $order->user?->name ?? 'زائر',
                    'email' => $order->user?->email ?? '—',
                    'date' => $order->created_at?->format('Y-m-d H:i') ?? '—',
                    'status' => $order->status_label,
                    'items' => (int) $order->items->sum('quantity'),
                    'subtotal' => $subtotal,
                    'shipping' => $shipping,
                    'discount' => $discount,
                    'points_discount' => (float) ($order->points_discount ?? 0),
                    'points_redeemed' => (int) ($order->points_redeemed ?? 0),
                    'points_earned' => (int) ($order->points_earned ?? 0),
                    'total' => $total,
                    'coupon' => $order->coupon_code ?: '—',
                ];
            })
            ->all();
    }

    public function totals(array $filters = []): array
    {
        $rows = $this->rows($filters);

        return [
            'items' => array_sum(array_column($rows, 'items')),
            'subtotal' => array_sum(array_column($rows, 'subtotal')),
            'shipping' => array_sum(array_column($rows, 'shipping')),
            'discount' => array_sum(array_column($rows, 'discount')),
            'points_discount' => array_sum(array_column($rows, 'points_discount')),
            'points_redeemed' => array_sum(array_column($rows, 'points_redeemed')),
            'points_earned' => array_sum(array_column($rows, 'points_earned')),
            'total' => array_sum(array_column($rows, 'total')),
        ];
    }

    public function meta(array $filters = []): array
    {
        $meta = [];

        $status = $filters['status'] ?? null;

        if (is_string($status) && in_array($status, Order::STATUSES, true)) {
            $meta[] = 'الحالة: ' . (Order::statusLabels()[$status] ?? $status);
        }

        if ((bool) ($filters['unread'] ?? false)) {
            $meta[] = 'الطلبات غير المقروءة فقط';
        }

        $search = trim((string) ($filters['q'] ?? ''));

        if ($search !== '') {
            $meta[] = 'نتيجة البحث: ' . $search;
        }

        return $meta === [] ? ['جميع الطلبات'] : $meta;
    }

    /**
     * @return array{total: int, revenue: float, average: float, unread: int, by_status: array<string, int>}
     */
    public function stats(): array
    {
        $total = Order::count();
        $active = Order::where('status', '!=', 'cancelled');
        $revenue = (float) (clone $active)->sum('total');
        $average = (float) (clone $active)->avg('total');

        $byStatus = array_fill_keys(Order::STATUSES, 0);

        foreach (Order::selectRaw('status, count(*) as c')->groupBy('status')->pluck('c', 'status') as $status => $count) {
            $byStatus[$status] = (int) $count;
        }

        return [
            'total' => $total,
            'revenue' => $revenue,
            'average' => $average,
            'unread' => Order::whereNull('admin_read_at')->count(),
            'by_status' => $byStatus,
        ];
    }

    /**
     * @param array<string, mixed> $filters
     */
    private function cacheKey(array $filters): string
    {
        ksort($filters);

        return md5((string) json_encode($filters));
    }
}
