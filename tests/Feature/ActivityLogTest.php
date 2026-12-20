<?php

use App\Models\ActivityLog;
use App\Models\Banner;
use App\Models\Category;
use App\Models\Coupon;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\ShippingZone;
use App\Models\User;
use App\Models\WhatsAppSetting;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

function activityAdmin(string $name = 'مدير السجل'): User
{
    $admin = User::factory()->create(['name' => $name]);
    $admin->forceFill(['role' => 'admin'])->save();

    return $admin;
}

function activityCategory(string $name = 'تصنيف السجل'): Category
{
    static $counter = 0;
    $counter++;

    return Category::create([
        'name' => $name,
        'slug' => 'activity-category-' . $counter . '-' . uniqid(),
    ]);
}

function activityProduct(array $attributes = []): Product
{
    static $counter = 0;
    $counter++;

    return Product::create(array_merge([
        'name' => 'منتج السجل ' . $counter,
        'slug' => 'activity-product-' . $counter . '-' . uniqid(),
        'price' => 1000,
        'stock' => 10,
    ], $attributes));
}

function activityOrder(User $user, ?Product $product = null): Order
{
    static $counter = 0;
    $counter++;
    $product ??= activityProduct();

    $order = Order::create([
        'user_id' => $user->id,
        'order_number' => 'ORD-ACT-' . $counter . '-' . uniqid(),
        'total' => 1000,
        'shipping_cost' => 0,
        'status' => 'pending',
        'shipping_address' => [
            'name' => $user->name,
            'phone' => '07700000000',
            'city' => 'بغداد',
            'address' => 'شارع السجل',
        ],
        'payment_method' => 'Cash on Delivery',
    ]);

    OrderItem::create([
        'order_id' => $order->id,
        'product_id' => $product->id,
        'quantity' => 1,
        'price' => 1000,
    ]);

    return $order;
}

test('creating a product records who created it', function () {
    $admin = activityAdmin('سالم المدير');
    $category = activityCategory();

    $this->actingAs($admin)
        ->post(route('admin.products.store'), [
            'name' => 'منتج جديد للسجل',
            'price' => 2500,
            'stock' => 8,
            'category_id' => $category->id,
        ])
        ->assertRedirect(route('admin.products.index'));

    $product = Product::where('name', 'منتج جديد للسجل')->firstOrFail();
    $log = ActivityLog::latest('id')->firstOrFail();

    expect($log->action)->toBe('created')
        ->and($log->subject_type)->toBe(Product::class)
        ->and($log->subject_id)->toBe($product->id)
        ->and($log->subject_label)->toBe('منتج جديد للسجل')
        ->and($log->user_id)->toBe($admin->id)
        ->and($log->changes)->toBeNull()
        ->and($log->action_label)->toBe('إضافة')
        ->and($log->type_label)->toBe('منتج')
        ->and($log->changes_list)->toBe([]);
});

test('updating a product records only the changed fields with old and new values', function () {
    $admin = activityAdmin();
    $category = activityCategory();
    $product = activityProduct([
        'name' => 'منتج قبل التعديل',
        'price' => 1000,
        'stock' => 10,
        'category_id' => $category->id,
    ]);

    $this->actingAs($admin)
        ->put(route('admin.products.update', $product), [
            'name' => 'منتج بعد التعديل',
            'price' => 1500,
            'stock' => 4,
            'category_id' => $category->id,
        ])
        ->assertRedirect(route('admin.products.index'));

    $log = ActivityLog::where('action', 'updated')->latest('id')->firstOrFail();
    $changes = $log->changes;

    expect($log->user_id)->toBe($admin->id)
        ->and($log->subject_label)->toBe('منتج بعد التعديل')
        ->and($changes)->toHaveKeys(['name', 'price', 'stock'])
        ->and($changes['name']['old'])->toBe('منتج قبل التعديل')
        ->and($changes['name']['new'])->toBe('منتج بعد التعديل')
        ->and($changes['price']['old'])->toBe('1,000 د.ع')
        ->and($changes['price']['new'])->toBe('1,500 د.ع')
        ->and($changes['stock']['old'])->toBe('10')
        ->and($changes['stock']['new'])->toBe('4')
        ->and($changes)->not->toHaveKey('updated_at')
        ->and($log->changes_list)->toHaveCount(3)
        ->and(collect($log->changes_list)->firstWhere('field', 'name')['label'])->toBe('الاسم');

    $this->actingAs($admin)
        ->get(route('admin.activity.index'))
        ->assertOk()
        ->assertSee('3 تغييرات')
        ->assertSee('الاسم:')
        ->assertSee('1,500 د.ع');
});

test('deleting a product keeps a log entry with its name after the product is gone', function () {
    $admin = activityAdmin();
    $product = activityProduct(['name' => 'منتج سيُحذف']);

    $this->actingAs($admin)
        ->delete(route('admin.products.destroy', $product))
        ->assertRedirect(route('admin.products.index'));

    expect(Product::withTrashed()->find($product->id))->toBeNull();

    $log = ActivityLog::where('action', 'deleted')->latest('id')->firstOrFail();

    expect($log->subject_type)->toBe(Product::class)
        ->and($log->subject_label)->toBe('منتج سيُحذف')
        ->and($log->user_id)->toBe($admin->id);
});

test('category and shipping changes are logged with their labels', function () {
    $admin = activityAdmin();

    // تصنيف: إضافة ثم تعديل ثم حذف
    $this->actingAs($admin)->post(route('admin.categories.store'), ['name' => 'تصنيف سجل جديد']);
    $category = Category::where('name', 'تصنيف سجل جديد')->firstOrFail();

    $this->actingAs($admin)->put(route('admin.categories.update', $category), ['name' => 'تصنيف سجل معدّل']);
    $this->actingAs($admin)->delete(route('admin.categories.destroy', $category));

    // محافظة توصيل: إضافة ثم تعديل
    $this->actingAs($admin)->post(route('admin.shipping.store'), ['city' => 'محافظة السجل', 'cost' => 3000]);
    $zone = ShippingZone::where('city', 'محافظة السجل')->firstOrFail();
    $this->actingAs($admin)->patch(route('admin.shipping.update', $zone), ['city' => 'محافظة السجل', 'cost' => 5000]);

    expect(ActivityLog::where('subject_type', Category::class)->pluck('action')->all())
        ->toBe(['created', 'updated', 'deleted'])
        ->and(ActivityLog::where('subject_type', Category::class)->where('action', 'updated')->first()->changes['name']['new'])
        ->toBe('تصنيف سجل معدّل');

    $zoneUpdate = ActivityLog::where('subject_type', ShippingZone::class)->where('action', 'updated')->firstOrFail();

    expect($zoneUpdate->subject_label)->toBe('محافظة السجل')
        ->and($zoneUpdate->changes['cost']['old'])->toBe('3,000 د.ع')
        ->and($zoneUpdate->changes['cost']['new'])->toBe('5,000 د.ع');
});

test('banner toggle and coupon deletion are logged', function () {
    Storage::fake('public');
    $admin = activityAdmin();

    $this->actingAs($admin)->post(route('admin.banners.store'), [
        'image' => UploadedFile::fake()->image('banner.jpg'),
        'title' => 'بانر السجل',
        'sort_order' => 1,
        'is_active' => 1,
    ]);

    $banner = Banner::where('title', 'بانر السجل')->firstOrFail();

    $this->actingAs($admin)->patch(route('admin.banners.toggle', $banner))->assertRedirect();

    $toggleLog = ActivityLog::where('subject_type', Banner::class)->where('action', 'updated')->latest('id')->firstOrFail();

    expect($toggleLog->subject_label)->toBe('بانر السجل')
        ->and($toggleLog->changes['is_active']['old'])->toBe('نعم')
        ->and($toggleLog->changes['is_active']['new'])->toBe('لا');

    $this->actingAs($admin)->post(route('admin.coupons.store'), [
        'code' => 'LOGTEST10',
        'discount_type' => 'percent',
        'value' => 10,
    ]);

    $coupon = Coupon::where('code', 'LOGTEST10')->firstOrFail();
    $this->actingAs($admin)->delete(route('admin.coupons.destroy', $coupon));

    $couponLog = ActivityLog::where('subject_type', Coupon::class)->where('action', 'deleted')->firstOrFail();

    expect($couponLog->subject_label)->toBe('LOGTEST10')
        ->and($couponLog->user_id)->toBe($admin->id);
});

test('order status changes and deletions are logged with the order number', function () {
    $admin = activityAdmin();
    $order = activityOrder(User::factory()->create());

    $this->actingAs($admin)
        ->patch(route('admin.orders.updateStatus', $order), ['status' => 'shipped'])
        ->assertRedirect();

    $statusLog = ActivityLog::where('subject_type', Order::class)->where('action', 'updated')->firstOrFail();

    expect($statusLog->subject_label)->toBe($order->order_number)
        ->and($statusLog->changes['status']['old'])->toBe('pending')
        ->and($statusLog->changes['status']['new'])->toBe('shipped');

    $this->actingAs($admin)
        ->delete(route('admin.orders.destroy', $order))
        ->assertRedirect(route('admin.orders.index'));

    $deleteLog = ActivityLog::where('subject_type', Order::class)->where('action', 'deleted')->firstOrFail();

    expect($deleteLog->subject_label)->toBe($order->order_number);
});

test('activity log page lists entries and filters by action type user and search', function () {
    $admin = activityAdmin('مدير الفلترة');
    $other = activityAdmin('مدير آخر');
    $product = activityProduct(['name' => 'منتج الفلترة المميز']);

    $this->actingAs($admin)->delete(route('admin.products.destroy', $product));
    $this->actingAs($other)->post(route('admin.categories.store'), ['name' => 'تصنيف الفلترة']);

    $this->actingAs($admin)
        ->get(route('admin.activity.index'))
        ->assertOk()
        ->assertSee('سجل النشاطات')
        ->assertSee('منتج الفلترة المميز')
        ->assertSee('تصنيف الفلترة')
        ->assertSee('مدير الفلترة')
        ->assertSee('مدير آخر')
        ->assertSee('عمليات الحذف');

    $this->actingAs($admin)
        ->get(route('admin.activity.index', ['action' => 'deleted']))
        ->assertOk()
        ->assertSee('منتج الفلترة المميز')
        ->assertDontSee('تصنيف الفلترة');

    $this->actingAs($admin)
        ->get(route('admin.activity.index', ['type' => 'category']))
        ->assertOk()
        ->assertSee('تصنيف الفلترة')
        ->assertDontSee('منتج الفلترة المميز');

    $this->actingAs($admin)
        ->get(route('admin.activity.index', ['user' => $other->id]))
        ->assertOk()
        ->assertSee('تصنيف الفلترة')
        ->assertDontSee('منتج الفلترة المميز');

    $this->actingAs($admin)
        ->get(route('admin.activity.index', ['q' => 'الفلترة المميز']))
        ->assertOk()
        ->assertSee('منتج الفلترة المميز')
        ->assertDontSee('تصنيف الفلترة');
});

test('activity log page is only available to admins', function () {
    $customer = User::factory()->create();

    $this->get(route('admin.activity.index'))->assertRedirect(route('login'));

    $this->actingAs($customer)
        ->get(route('admin.activity.index'))
        ->assertForbidden();
});

test('sensitive settings tokens are never stored in the activity log', function () {
    $admin = activityAdmin();

    $payload = [
        'provider' => 'log',
        'is_enabled' => 1,
        'country_code' => '964',
        'admin_phone' => '07700000000',
        'low_stock_threshold' => 5,
        'store_name' => 'متجر الأسرار',
        'access_token' => 'super-secret-access-token',
        'instance_token' => 'super-secret-instance-token',
        'verify_token' => 'super-secret-verify-token',
    ];

    $this->actingAs($admin)->put(route('admin.settings.whatsapp.update'), $payload)->assertRedirect();

    $payload['store_name'] = 'متجر الأسرار المعدّل';
    $this->actingAs($admin)->put(route('admin.settings.whatsapp.update'), $payload)->assertRedirect();

    $log = ActivityLog::where('subject_type', WhatsAppSetting::class)->where('action', 'updated')->latest('id')->firstOrFail();
    $encoded = json_encode($log->changes, JSON_UNESCAPED_UNICODE);

    expect($log->changes)->toHaveKey('store_name')
        ->and($log->changes['store_name']['new'])->toBe('متجر الأسرار المعدّل')
        ->and($encoded)->not->toContain('super-secret')
        ->and($log->changes)->not->toHaveKey('access_token')
        ->and($log->changes)->not->toHaveKey('instance_token')
        ->and($log->changes)->not->toHaveKey('verify_token');
});
