<?php

use App\Models\Category;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\User;
use App\Services\Reports\OrdersReport;

function reportAdmin(string $name = 'مدير التقارير'): User
{
    $admin = User::factory()->create(['name' => $name]);
    $admin->forceFill(['role' => 'admin'])->save();

    return $admin;
}

function reportProduct(string $name, array $attributes = []): Product
{
    static $counter = 0;
    $counter++;

    return Product::create(array_merge([
        'name' => $name,
        'slug' => 'report-product-' . $counter . '-' . uniqid(),
        'price' => 2000,
        'stock' => 7,
    ], $attributes));
}

function reportOrder(User $user, array $overrides = []): Order
{
    static $counter = 0;
    $counter++;

    $product = reportProduct('منتج الطلب ' . $counter, ['price' => 1000, 'stock' => 10]);

    $attributes = array_merge([
        'user_id' => $user->id,
        'order_number' => 'ORD-RPT-' . $counter . '-' . uniqid(),
        'total' => 2500,
        'shipping_cost' => 500,
        'status' => 'pending',
        'shipping_address' => [
            'name' => $user->name,
            'phone' => '07700000000',
            'city' => 'بغداد',
            'address' => 'شارع التقارير',
        ],
        'payment_method' => 'Cash on Delivery',
    ], $overrides);

    $adminReadAt = $attributes['admin_read_at'] ?? null;
    unset($attributes['admin_read_at']);

    $order = Order::create($attributes);

    if ($adminReadAt !== null) {
        $order->forceFill(['admin_read_at' => $adminReadAt])->save();
    }

    OrderItem::create([
        'order_id' => $order->id,
        'product_id' => $product->id,
        'quantity' => 2,
        'price' => 1000,
    ]);

    return $order;
}

/**
 * يقرأ كل ملفات XML داخل ملف xlsx ويعيدها كنص واحد للبحث عن القيم.
 */
function reportXlsxXml(string $binary): string
{
    $dir = storage_path('framework/cache/reports');
    if (! is_dir($dir)) {
        mkdir($dir, 0775, true);
    }

    $path = $dir . DIRECTORY_SEPARATOR . 'report_xlsx_test_' . bin2hex(random_bytes(8)) . '.xlsx';
    file_put_contents($path, $binary);

    $zip = new ZipArchive();
    expect($zip->open($path))->toBeTrue();

    $xml = '';
    for ($i = 0; $i < $zip->numFiles; $i++) {
        $name = $zip->getNameIndex($i);
        if (is_string($name) && str_ends_with($name, '.xml')) {
            $xml .= (string) $zip->getFromIndex($i);
        }
    }

    $zip->close();
    @unlink($path);

    return $xml;
}

test('admin can view the reports page with summary stats and export buttons', function () {
    $admin = reportAdmin();
    $customer = User::factory()->create(['name' => 'زبون التقارير']);
    reportOrder($customer, ['status' => 'paid', 'total' => 4000]);
    reportOrder($customer, ['status' => 'cancelled', 'total' => 9000]);
    reportProduct('منتج الصفحة', ['stock' => 2, 'is_featured' => true]);

    $this->actingAs($admin)
        ->get(route('admin.reports.index'))
        ->assertOk()
        ->assertSee('التقارير والتصدير')
        ->assertSee('تقرير الطلبات')
        ->assertSee('تقرير المنتجات')
        ->assertSee('تصدير Excel')
        ->assertSee('تصدير PDF')
        ->assertSee('الإيرادات (غير الملغاة)')
        ->assertSee('مخزون منخفض')
        ->assertSee(route('admin.reports.orders.export', 'xlsx'), false)
        ->assertSee(route('admin.reports.orders.export', 'pdf'), false)
        ->assertSee(route('admin.reports.products.export', 'xlsx'), false)
        ->assertSee(route('admin.reports.products.export', 'pdf'), false);

    // أزرار التصدير ظاهرة أيضاً في صفحتي الطلبات والمنتجات
    $this->actingAs($admin)
        ->get(route('admin.orders.index'))
        ->assertOk()
        ->assertSee(route('admin.reports.orders.export', 'xlsx'), false)
        ->assertSee(route('admin.reports.orders.export', 'pdf'), false);

    $this->actingAs($admin)
        ->get(route('admin.products.index'))
        ->assertOk()
        ->assertSee(route('admin.reports.products.export', 'xlsx'), false)
        ->assertSee(route('admin.reports.products.export', 'pdf'), false);
});

test('orders can be exported to excel with customer totals and coupon', function () {
    $admin = reportAdmin();
    $customer = User::factory()->create(['name' => 'أحمد الزبون']);
    $order = reportOrder($customer, [
        'status' => 'paid',
        'total' => 2300,
        'shipping_cost' => 500,
        'coupon_code' => 'SAVE10',
    ]);

    $response = $this->actingAs($admin)
        ->get(route('admin.reports.orders.export', 'xlsx'))
        ->assertOk()
        ->assertHeader('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');

    expect($response->headers->get('Content-Disposition'))
        ->toContain('attachment')
        ->toContain('orders-report-')
        ->toContain('.xlsx');

    $content = $response->getContent();
    expect(substr($content, 0, 2))->toBe('PK');

    $xml = reportXlsxXml($content);

    expect($xml)
        ->toContain('رقم الطلب')
        ->toContain('العميل')
        ->toContain($order->order_number)
        ->toContain('أحمد الزبون')
        ->toContain('تم الدفع')
        ->toContain('SAVE10')
        ->toContain('الإجمالي');
});

test('orders excel export respects status unread and search filters', function () {
    $admin = reportAdmin();
    $paidCustomer = User::factory()->create(['name' => 'عميل مدفوع']);
    $pendingCustomer = User::factory()->create(['name' => 'عميل منتظر']);

    $paidOrder = reportOrder($paidCustomer, [
        'status' => 'paid',
        'admin_read_at' => now(),
        'order_number' => 'ORD-PAID-FILTER',
    ]);
    $pendingOrder = reportOrder($pendingCustomer, [
        'status' => 'pending',
        'admin_read_at' => null,
        'order_number' => 'ORD-PENDING-FILTER',
    ]);

    $paidXml = reportXlsxXml($this->actingAs($admin)
        ->get(route('admin.reports.orders.export', ['format' => 'xlsx', 'status' => 'paid']))
        ->assertOk()
        ->getContent());

    expect($paidXml)->toContain($paidOrder->order_number)
        ->not->toContain($pendingOrder->order_number);

    $unreadXml = reportXlsxXml($this->actingAs($admin)
        ->get(route('admin.reports.orders.export', ['format' => 'xlsx', 'unread' => 1]))
        ->assertOk()
        ->getContent());

    expect($unreadXml)->toContain($pendingOrder->order_number)
        ->not->toContain($paidOrder->order_number);

    $searchXml = reportXlsxXml($this->actingAs($admin)
        ->get(route('admin.reports.orders.export', ['format' => 'xlsx', 'q' => 'عميل مدفوع']))
        ->assertOk()
        ->getContent());

    expect($searchXml)->toContain($paidOrder->order_number)
        ->and($searchXml)->toContain('عميل مدفوع')
        ->and($searchXml)->not->toContain($pendingOrder->order_number);
});

test('orders report computes subtotal shipping discount and totals correctly', function () {
    $customer = User::factory()->create(['name' => 'زبون الحساب']);
    reportOrder($customer, [
        'status' => 'delivered',
        'total' => 2300,
        'shipping_cost' => 500,
    ]);

    $report = app(OrdersReport::class);
    $rows = $report->rows();
    $totals = $report->totals();

    // صنفان × 1000 = 2000، توصيل 500، إجمالي 2300 => الخصم 200
    expect($rows)->toHaveCount(1)
        ->and($rows[0]['items'])->toBe(2)
        ->and($rows[0]['subtotal'])->toBe(2000.0)
        ->and($rows[0]['shipping'])->toBe(500.0)
        ->and($rows[0]['discount'])->toBe(200.0)
        ->and($rows[0]['total'])->toBe(2300.0)
        ->and($totals['items'])->toBe(2)
        ->and($totals['total'])->toBe(2300.0);
});

test('orders report includes loyalty points columns in rows totals and excel export', function () {
    $admin = reportAdmin();
    $customer = User::factory()->create(['name' => 'زبون النقاط']);
    reportOrder($customer, [
        'status' => 'paid',
        'total' => 2300,
        'shipping_cost' => 500,
        'points_discount' => 200,
        'points_redeemed' => 200,
        'points_earned' => 89,
    ]);

    $report = app(OrdersReport::class);
    $columns = array_column($report->columns(), 'key');
    $rows = $report->rows();
    $totals = $report->totals();

    expect($columns)->toContain('points_discount', 'points_redeemed', 'points_earned')
        ->and($rows[0]['points_discount'])->toBe(200.0)
        ->and($rows[0]['points_redeemed'])->toBe(200)
        ->and($rows[0]['points_earned'])->toBe(89)
        ->and($totals['points_discount'])->toBe(200.0)
        ->and($totals['points_redeemed'])->toBe(200)
        ->and($totals['points_earned'])->toBe(89);

    $xml = reportXlsxXml($this->actingAs($admin)
        ->get(route('admin.reports.orders.export', 'xlsx'))
        ->assertOk()
        ->getContent());

    expect($xml)->toContain('خصم النقاط')
        ->toContain('نقاط مستبدلة')
        ->toContain('نقاط مكتسبة');
});

test('products can be exported to excel with prices stock and totals', function () {
    $admin = reportAdmin();
    $category = Category::create(['name' => 'إلكترونيات التقرير', 'slug' => 'report-electronics-' . uniqid()]);
    reportProduct('هاتف التقرير', [
        'category_id' => $category->id,
        'price' => 3000,
        'sale_price' => 2500,
        'stock' => 4,
        'is_featured' => true,
    ]);
    reportProduct('سماعة التقرير', [
        'category_id' => $category->id,
        'price' => 800,
        'stock' => 6,
    ]);

    $response = $this->actingAs($admin)
        ->get(route('admin.reports.products.export', 'xlsx'))
        ->assertOk()
        ->assertHeader('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');

    expect($response->headers->get('Content-Disposition'))
        ->toContain('products-report-')
        ->toContain('.xlsx');

    $content = $response->getContent();
    expect(substr($content, 0, 2))->toBe('PK');

    $xml = reportXlsxXml($content);

    expect($xml)
        ->toContain('اسم المنتج')
        ->toContain('هاتف التقرير')
        ->toContain('سماعة التقرير')
        ->toContain('إلكترونيات التقرير')
        ->toContain('السعر النهائي')
        ->toContain('الإجمالي');
});

test('orders and products can be exported to pdf', function () {
    $admin = reportAdmin();
    $customer = User::factory()->create(['name' => 'زبون PDF']);
    reportOrder($customer, ['status' => 'shipped', 'order_number' => 'ORD-PDF-CHECK']);
    reportProduct('منتج PDF', ['price' => 1500, 'stock' => 3]);

    $ordersPdf = $this->actingAs($admin)
        ->get(route('admin.reports.orders.export', 'pdf'))
        ->assertOk()
        ->assertHeader('Content-Type', 'application/pdf');

    expect($ordersPdf->headers->get('Content-Disposition'))
        ->toContain('orders-report-')
        ->toContain('.pdf')
        ->and(substr($ordersPdf->getContent(), 0, 5))->toBe('%PDF-')
        ->and(strlen($ordersPdf->getContent()))->toBeGreaterThan(1500);

    $productsPdf = $this->actingAs($admin)
        ->get(route('admin.reports.products.export', 'pdf'))
        ->assertOk()
        ->assertHeader('Content-Type', 'application/pdf');

    expect($productsPdf->headers->get('Content-Disposition'))
        ->toContain('products-report-')
        ->toContain('.pdf')
        ->and(substr($productsPdf->getContent(), 0, 5))->toBe('%PDF-')
        ->and(strlen($productsPdf->getContent()))->toBeGreaterThan(1500);
});

test('reports and exports are only available to admins', function () {
    $customer = User::factory()->create();

    $this->get(route('admin.reports.index'))->assertRedirect(route('login'));
    $this->get(route('admin.reports.orders.export', 'xlsx'))->assertRedirect(route('login'));
    $this->get(route('admin.reports.products.export', 'pdf'))->assertRedirect(route('login'));

    $this->actingAs($customer)->get(route('admin.reports.index'))->assertForbidden();
    $this->actingAs($customer)->get(route('admin.reports.orders.export', 'xlsx'))->assertForbidden();
    $this->actingAs($customer)->get(route('admin.reports.products.export', 'pdf'))->assertForbidden();
});

test('unsupported export formats return 404', function () {
    $admin = reportAdmin();

    $this->actingAs($admin)->get('/admin/reports/orders/export/csv')->assertNotFound();
    $this->actingAs($admin)->get('/admin/reports/products/export/doc')->assertNotFound();
});
