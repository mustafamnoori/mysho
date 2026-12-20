<?php

use App\Models\Order;
use App\Models\Product;
use App\Models\ShippingZone;
use App\Models\User;
use App\Models\WhatsAppMessage;
use App\Models\WhatsAppSetting;
use App\Models\WhatsAppTemplate;
use App\Services\WhatsApp\PhoneNormalizer;
use App\Services\WhatsApp\WhatsAppNotifier;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

function waAdmin(): User
{
    $admin = User::factory()->create();
    $admin->forceFill(['role' => 'admin'])->save();

    return $admin;
}

function waSettings(array $overrides = []): WhatsAppSetting
{
    WhatsAppSetting::query()->delete();

    return WhatsAppSetting::create(array_merge([
        'provider' => 'ultramsg',
        'instance_id' => 'instance12345',
        'instance_token' => 'ultra-token-secret',
        'country_code' => '964',
        'admin_phone' => '9647701112233',
        'low_stock_threshold' => 5,
        'store_name' => 'متجر التجربة',
        'is_enabled' => true,
    ], $overrides));
}

function waProduct(string $name = 'حقيبة جلدية', int $stock = 10): Product
{
    static $counter = 0;
    $counter++;

    return Product::create([
        'name' => $name . ' ' . $counter,
        'slug' => 'wa-product-' . $counter,
        'price' => 5000,
        'stock' => $stock,
    ]);
}

function waOrder(User $user, Product $product, array $overrides = []): Order
{
    $order = Order::create(array_merge([
        'user_id' => $user->id,
        'order_number' => 'ORD-WA-' . strtoupper(Str::random(6)),
        'total' => 10500,
        'shipping_cost' => 5000,
        'status' => 'pending',
        'shipping_address' => [
            'name' => $user->name,
            'phone' => '07701234567',
            'city' => 'بغداد',
            'address' => 'شارع الرشيد',
        ],
        'payment_method' => 'Cash on Delivery',
        'whatsapp_opt_in' => true,
    ], $overrides));

    $order->items()->create([
        'product_id' => $product->id,
        'quantity' => 1,
        'price' => 5000,
    ]);

    return $order;
}

function fakeUltraMsg(): void
{
    Http::fake([
        'api.ultramsg.com/*' => Http::response(['sent' => true, 'id' => 'msg-1'], 200),
    ]);
}

test('the phone normalizer understands iraqi number formats', function () {
    expect(PhoneNormalizer::normalize('07701234567'))->toBe('9647701234567')
        ->and(PhoneNormalizer::normalize('+964 770 123 4567'))->toBe('9647701234567')
        ->and(PhoneNormalizer::normalize('00964 770 123 4567'))->toBe('9647701234567')
        ->and(PhoneNormalizer::normalize('7701234567'))->toBe('9647701234567')
        ->and(PhoneNormalizer::normalize('0770123456'))->toBeNull()
        ->and(PhoneNormalizer::normalize('abc'))->toBeNull()
        ->and(PhoneNormalizer::normalize(''))->toBeNull()
        ->and(PhoneNormalizer::format('07701234567'))->toBe('+9647701234567');
});

test('guests and normal users cannot access the whatsapp admin pages', function () {
    $this->get(route('admin.settings.whatsapp'))->assertRedirect(route('login'));

    $user = User::factory()->create();

    $this->actingAs($user)->get(route('admin.settings.whatsapp'))->assertForbidden();
    $this->actingAs($user)->get(route('admin.settings.whatsapp.templates.edit', 'welcome'))->assertForbidden();
});

test('the whatsapp admin page lists templates and never prints stored tokens', function () {
    $admin = waAdmin();
    waSettings();

    $this->actingAs($admin)
        ->get(route('admin.settings.whatsapp'))
        ->assertOk()
        ->assertSee('واتساب')
        ->assertSee('رسالة الترحيب')
        ->assertSee('تنبيه طلب جديد')
        ->assertSee('UltraMsg')
        ->assertDontSee('ultra-token-secret');
});

test('admin settings keep tokens encrypted and preserve them when left empty', function () {
    $admin = waAdmin();

    $this->actingAs($admin)
        ->put(route('admin.settings.whatsapp.update'), [
            'provider' => 'ultramsg',
            'instance_id' => 'instance777',
            'instance_token' => 'super-secret-token',
            'country_code' => '964',
            'admin_phone' => '07701112233',
            'low_stock_threshold' => 4,
            'store_name' => 'متجر واتساب',
            'is_enabled' => 1,
        ])
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    $setting = WhatsAppSetting::current();

    expect($setting->provider)->toBe('ultramsg')
        ->and($setting->admin_phone)->toBe('9647701112233')
        ->and($setting->instance_token)->toBe('super-secret-token')
        ->and($setting->is_enabled)->toBeTrue();

    expect(DB::table('whatsapp_settings')->value('instance_token'))->not->toBe('super-secret-token');

    $this->actingAs($admin)
        ->put(route('admin.settings.whatsapp.update'), [
            'provider' => 'ultramsg',
            'instance_id' => 'instance777',
            'instance_token' => '',
            'country_code' => '964',
            'admin_phone' => '07701112233',
            'low_stock_threshold' => 4,
            'store_name' => 'متجر واتساب',
            'is_enabled' => 1,
        ])
        ->assertSessionHasNoErrors();

    expect(WhatsAppSetting::current()->instance_token)->toBe('super-secret-token');
});

test('invalid admin phone is rejected with an inline error', function () {
    $admin = waAdmin();

    $this->actingAs($admin)
        ->from(route('admin.settings.whatsapp'))
        ->put(route('admin.settings.whatsapp.update'), [
            'provider' => 'log',
            'country_code' => '964',
            'admin_phone' => '123',
            'low_stock_threshold' => 5,
            'store_name' => 'متجر',
            'is_enabled' => 1,
        ])
        ->assertRedirect(route('admin.settings.whatsapp'))
        ->assertSessionHasErrors('admin_phone');
});

test('registration sends a welcome message only when consent is given', function () {
    fakeUltraMsg();
    waSettings();

    $this->post(route('register'), [
        'name' => 'عميل واتساب',
        'email' => 'wa-consent@example.com',
        'phone' => '07701234567',
        'whatsapp_opt_in' => 1,
        'password' => 'Password123!',
        'password_confirmation' => 'Password123!',
    ])->assertRedirect('/products');

    $user = User::where('email', 'wa-consent@example.com')->first();

    expect($user->phone)->toBe('9647701234567')
        ->and($user->whatsapp_opt_in_at)->not->toBeNull();

    $message = WhatsAppMessage::where('template_key', 'welcome')->first();

    expect($message)->not->toBeNull()
        ->and($message->recipient)->toBe('9647701234567')
        ->and($message->status)->toBe('sent');

    $this->post(route('logout'));

    $this->post(route('register'), [
        'name' => 'عميل بدون موافقة',
        'email' => 'wa-no-consent@example.com',
        'phone' => '07701234568',
        'password' => 'Password123!',
        'password_confirmation' => 'Password123!',
    ])->assertRedirect('/products');

    expect(User::where('email', 'wa-no-consent@example.com')->first()->whatsapp_opt_in_at)->toBeNull()
        ->and(WhatsAppMessage::where('recipient', '9647701234568')->exists())->toBeFalse();
});

test('registration rejects an invalid phone with a field error', function () {
    $this->from(route('register'))->post(route('register'), [
        'name' => 'عميل',
        'email' => 'wa-bad-phone@example.com',
        'phone' => '123',
        'whatsapp_opt_in' => 1,
        'password' => 'Password123!',
        'password_confirmation' => 'Password123!',
    ])->assertRedirect(route('register'))
        ->assertSessionHasErrors('phone');
});

test('checkout sends the order confirmation and an admin alert', function () {
    fakeUltraMsg();
    waSettings();

    $user = User::factory()->create();
    $product = waProduct(stock: 10);
    $zone = ShippingZone::firstOrCreate(['city' => 'بغداد'], ['cost' => 5000, 'is_active' => true]);

    $this->actingAs($user)
        ->withSession(['cart' => [
            $product->id => ['product_id' => $product->id, 'quantity' => 1],
        ]])
        ->post(route('checkout.store'), [
            'name' => 'مشتري واتساب',
            'phone' => '07701234567',
            'shipping_zone_id' => $zone->id,
            'address' => 'شارع الرشيد',
            'whatsapp_opt_in' => 1,
        ])
        ->assertRedirect();

    $order = Order::first();

    expect($order)->not->toBeNull()
        ->and((bool) $order->whatsapp_opt_in)->toBeTrue();

    expect(WhatsAppMessage::where('template_key', 'order_placed')->where('order_id', $order->id)->count())->toBe(1)
        ->and(WhatsAppMessage::where('template_key', 'admin_new_order')->where('order_id', $order->id)->count())->toBe(1);
});

test('a failing whatsapp provider never breaks checkout', function () {
    Http::fake([
        'api.ultramsg.com/*' => Http::response(['sent' => false, 'message' => 'invalid token'], 401),
    ]);

    waSettings();

    $user = User::factory()->create();
    $product = waProduct(stock: 10);
    $zone = ShippingZone::firstOrCreate(['city' => 'بغداد'], ['cost' => 5000, 'is_active' => true]);

    $response = $this->actingAs($user)
        ->withSession(['cart' => [
            $product->id => ['product_id' => $product->id, 'quantity' => 1],
        ]])
        ->post(route('checkout.store'), [
            'name' => 'مشتري',
            'phone' => '07701234567',
            'shipping_zone_id' => $zone->id,
            'address' => 'شارع الرشيد',
            'whatsapp_opt_in' => 1,
        ]);

    $order = Order::first();

    expect($order)->not->toBeNull()
        ->and($response->headers->get('Location'))->toContain('/checkout/success/' . $order->id);

    expect(WhatsAppMessage::where('status', 'failed')->count())->toBeGreaterThan(0);
});

test('changing the order status notifies the customer exactly once per real change', function () {
    fakeUltraMsg();
    waSettings();

    $admin = waAdmin();
    $customer = User::factory()->create();
    $order = waOrder($customer, waProduct());

    $this->actingAs($admin)
        ->patch(route('admin.orders.updateStatus', $order), ['status' => 'shipped'])
        ->assertRedirect();

    expect(WhatsAppMessage::where('template_key', 'order_status')->where('order_id', $order->id)->count())->toBe(1);

    // نفس الحالة مع ملاحظة إدارية لا ترسل رسالة جديدة.
    $this->actingAs($admin)
        ->patch(route('admin.orders.updateStatus', $order), ['status' => 'shipped', 'note' => 'تم التواصل مع العميل'])
        ->assertRedirect();

    expect(WhatsAppMessage::where('template_key', 'order_status')->count())->toBe(1);
});

test('low stock alerts the admin once and resets after restocking', function () {
    fakeUltraMsg();
    waSettings();

    $notifier = app(WhatsAppNotifier::class);
    $product = waProduct('منتج قارب النفاد', stock: 3);

    expect($notifier->adminLowStock($product->refresh()))->toBeTrue();
    expect(WhatsAppMessage::where('template_key', 'admin_low_stock')->count())->toBe(1);

    // الفحص الثاني لا يكرر التنبيه.
    expect($notifier->adminLowStock($product->refresh()))->toBeFalse();
    expect(WhatsAppMessage::where('template_key', 'admin_low_stock')->count())->toBe(1);

    // إعادة التعبئة تصفّر العلامة، ثم نزول المخزون ينبّه من جديد.
    $product->update(['stock' => 20]);
    expect($notifier->adminLowStock($product->refresh()))->toBeFalse();

    $product->update(['stock' => 1]);
    expect($notifier->adminLowStock($product->refresh()))->toBeTrue();
    expect(WhatsAppMessage::where('template_key', 'admin_low_stock')->count())->toBe(2);
});

test('admin template editor saves custom text and resets to the default', function () {
    $admin = waAdmin();

    $this->actingAs($admin)
        ->put(route('admin.settings.whatsapp.templates.update', 'order_placed'), [
            'template_name' => 'order_placed_v2',
            'language' => 'ar',
            'body' => 'أهلاً {{name}}، طلبك {{order_number}} وصل.',
            'param_keys' => ['name', 'order_number'],
            'is_enabled' => 1,
        ])
        ->assertRedirect(route('admin.settings.whatsapp.templates.edit', 'order_placed'))
        ->assertSessionHasNoErrors();

    $template = WhatsAppTemplate::where('key', 'order_placed')->first();

    expect($template->body)->toBe('أهلاً {{name}}، طلبك {{order_number}} وصل.')
        ->and($template->params)->toBe(['name', 'order_number']);

    $this->actingAs($admin)
        ->delete(route('admin.settings.whatsapp.templates.reset', 'order_placed'))
        ->assertSessionHas('success');

    expect(WhatsAppTemplate::where('key', 'order_placed')->exists())->toBeFalse();
});

test('the admin can preview any whatsapp template', function () {
    $admin = waAdmin();

    $this->actingAs($admin)
        ->get(route('admin.settings.whatsapp.templates.preview', 'order_placed'))
        ->assertOk()
        ->assertSee('ORD-DEMO-1001')
        ->assertSee('dir="rtl"', false);

    $this->actingAs($admin)
        ->get(route('admin.settings.whatsapp.templates.edit', 'missing'))
        ->assertNotFound();
});

test('a test message is recorded in log mode', function () {
    $admin = waAdmin();
    waSettings(['provider' => 'log', 'is_enabled' => true]);

    $this->actingAs($admin)
        ->post(route('admin.settings.whatsapp.test'), ['phone' => '07701234567'])
        ->assertRedirect()
        ->assertSessionHas('success');

    $message = WhatsAppMessage::where('template_key', 'test')->first();

    expect($message)->not->toBeNull()
        ->and($message->provider)->toBe('log')
        ->and($message->recipient)->toBe('9647701234567');
});

test('a failed resend from the log does not throw', function () {
    Http::fake([
        'api.ultramsg.com/*' => Http::response(['sent' => false, 'message' => 'rejected'], 400),
    ]);

    $admin = waAdmin();
    waSettings();

    $message = WhatsAppMessage::create([
        'provider' => 'ultramsg',
        'template_key' => 'welcome',
        'recipient' => '9647701234567',
        'status' => 'failed',
        'body' => 'مرحباً',
        'variables' => ['name' => 'عميل', 'store_name' => 'متجر'],
        'error' => 'rejected',
    ]);

    $this->actingAs($admin)
        ->post(route('admin.settings.whatsapp.messages.resend', $message))
        ->assertRedirect()
        ->assertSessionHas('error');
});
