<?php

use App\Mail\OrderStatusChangedMail;
use App\Mail\PasswordResetMail;
use App\Mail\WelcomeMail;
use App\Models\EmailTemplate;
use App\Models\MailSetting;
use App\Models\Order;
use App\Models\Product;
use App\Models\ShippingZone;
use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

function mailCenterAdmin(): User
{
    $admin = User::factory()->create();
    $admin->forceFill(['role' => 'admin'])->save();

    return $admin;
}

function mailCenterProduct(): Product
{
    static $counter = 0;
    $counter++;

    return Product::create([
        'name' => 'منتج بريد الإدارة ' . $counter,
        'slug' => 'mail-center-product-' . $counter,
        'price' => 2750,
        'stock' => 10,
    ]);
}

function mailCenterOrder(User $user, Product $product, string $status = 'pending'): Order
{
    $order = Order::create([
        'user_id' => $user->id,
        'order_number' => 'ORD-MAIL-' . strtoupper(Str::random(6)),
        'total' => 10500,
        'shipping_cost' => 5000,
        'status' => $status,
        'shipping_address' => [
            'name' => $user->name,
            'phone' => '07701234567',
            'city' => 'بغداد',
            'address' => 'شارع الرشيد، بناية 12',
        ],
        'payment_method' => 'Cash on Delivery',
    ]);

    $order->items()->create([
        'product_id' => $product->id,
        'quantity' => 2,
        'price' => 2750,
    ]);

    return $order;
}

function mailCenterSettingsPayload(array $overrides = []): array
{
    return array_merge([
        'provider' => 'gmail',
        'username' => 'shop@gmail.com',
        'password' => 'app-password-1234',
        'from_name' => 'متجري',
        'from_address' => 'shop@gmail.com',
        'store_name' => 'متجري',
        'brand_color' => '#ff3351',
        'support_email' => 'support@myshop.test',
        'footer_text' => 'هذا بريد آلي — يرجى عدم الرد عليه.',
        'is_enabled' => 1,
    ], $overrides);
}

function mailCenterTemplatePayload(array $overrides = []): array
{
    return array_merge([
        'subject' => 'رسالة مخصصة',
        'heading' => 'عنوان مخصص',
        'intro' => 'مقدمة مخصصة',
        'body' => 'نص مخصص',
        'cta_label' => 'اذهب الآن',
        'footer_note' => 'ملاحظة مخصصة',
        'show_items' => 1,
        'show_address' => 1,
        'is_enabled' => 1,
    ], $overrides);
}

test('guests cannot access the mail center', function () {
    $this->get(route('admin.settings.mail'))->assertRedirect(route('login'));
});

test('non admin users cannot access the mail center', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->get(route('admin.settings.mail'))->assertForbidden();
    $this->actingAs($user)->get(route('admin.settings.mail.templates.edit', 'welcome'))->assertForbidden();
});

test('the admin mail page lists all editable templates', function () {
    $admin = mailCenterAdmin();

    $this->actingAs($admin)
        ->get(route('admin.settings.mail'))
        ->assertOk()
        ->assertSee('البريد الإلكتروني')
        ->assertSee('رسالة الترحيب')
        ->assertSee('تأكيد الطلب')
        ->assertSee('إعادة تعيين كلمة المرور')
        ->assertSee('حالة الطلب: تم الشحن');
});

test('saving gmail settings forces the gmail server and encrypts the password', function () {
    $admin = mailCenterAdmin();

    $this->actingAs($admin)
        ->put(route('admin.settings.mail.update'), mailCenterSettingsPayload([
            'host' => 'evil.example.com',
            'port' => 25,
            'scheme' => 'none',
            'from_address' => 'other@example.com',
        ]))
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    $setting = MailSetting::current();

    expect($setting->provider)->toBe('gmail')
        ->and($setting->host)->toBe('smtp.gmail.com')
        ->and($setting->port)->toBe(587)
        ->and($setting->scheme)->toBe('tls')
        ->and($setting->from_address)->toBe('shop@gmail.com')
        ->and($setting->is_enabled)->toBeTrue();

    $raw = DB::table('mail_settings')->value('password');

    expect($raw)->not->toBe('app-password-1234')
        ->and($setting->password)->toBe('app-password-1234');

    $this->actingAs($admin)
        ->get(route('admin.settings.mail'))
        ->assertOk()
        ->assertDontSee('app-password-1234');
});

test('the stored smtp password is kept when the field is left empty', function () {
    $admin = mailCenterAdmin();

    $this->actingAs($admin)->put(route('admin.settings.mail.update'), mailCenterSettingsPayload());

    $this->actingAs($admin)
        ->put(route('admin.settings.mail.update'), mailCenterSettingsPayload(['password' => '']))
        ->assertSessionHasNoErrors();

    expect(MailSetting::current()->password)->toBe('app-password-1234');
});

test('saved mail settings are applied to the runtime config', function () {
    $admin = mailCenterAdmin();

    $this->actingAs($admin)->put(route('admin.settings.mail.update'), mailCenterSettingsPayload());

    $this->actingAs($admin)->get(route('admin.settings.mail'))->assertOk();

    expect(config('mail.default'))->toBe('smtp')
        ->and(config('mail.mailers.smtp.host'))->toBe('smtp.gmail.com')
        ->and(config('mail.mailers.smtp.port'))->toBe(587)
        ->and(config('mail.mailers.smtp.scheme'))->toBe('smtp')
        ->and(config('mail.mailers.smtp.username'))->toBe('shop@gmail.com')
        ->and(config('mail.mailers.smtp.password'))->toBe('app-password-1234')
        ->and(config('mail.from.address'))->toBe('shop@gmail.com');
});

test('disabling the settings falls back to the env mailer', function () {
    $admin = mailCenterAdmin();

    $this->actingAs($admin)->put(route('admin.settings.mail.update'), mailCenterSettingsPayload(['is_enabled' => 0]));

    $this->actingAs($admin)->get(route('admin.settings.mail'))->assertOk();

    expect(config('mail.default'))->toBe('array');
});

test('resetting the settings deletes the saved row', function () {
    $admin = mailCenterAdmin();

    $this->actingAs($admin)->put(route('admin.settings.mail.update'), mailCenterSettingsPayload());

    expect(MailSetting::current())->not->toBeNull();

    $this->actingAs($admin)
        ->delete(route('admin.settings.mail.reset'))
        ->assertRedirect()
        ->assertSessionHas('success');

    expect(MailSetting::current())->toBeNull();
});

test('invalid settings show inline field errors', function () {
    $admin = mailCenterAdmin();

    $this->actingAs($admin)
        ->from(route('admin.settings.mail'))
        ->put(route('admin.settings.mail.update'), mailCenterSettingsPayload([
            'provider' => 'custom',
            'host' => '',
            'port' => 70000,
            'brand_color' => 'red',
        ]))
        ->assertRedirect(route('admin.settings.mail'))
        ->assertSessionHasErrors(['host', 'port', 'brand_color']);
});

test('the welcome email uses the customized template and replaces placeholders', function () {
    mailCenterAdmin();
    $customer = User::factory()->create(['name' => 'ليلى محمد']);

    EmailTemplate::updateOrCreate(['key' => 'welcome'], mailCenterTemplatePayload([
        'subject' => 'مرحباً {{name}} في {{store_name}}',
        'heading' => 'أهلاً {{name}}',
        'intro' => 'مقدمة خاصة بـ {{name}}',
    ]));

    $html = (new WelcomeMail($customer))->render();

    expect($html)
        ->toContain('أهلاً ليلى محمد')
        ->toContain('مقدمة خاصة بـ ليلى محمد')
        ->toContain('نص مخصص')
        ->toContain('اذهب الآن');
});

test('template text is escaped to prevent html injection', function () {
    $customer = User::factory()->create();

    EmailTemplate::updateOrCreate(['key' => 'welcome'], mailCenterTemplatePayload([
        'body' => '<script>alert(1)</script>',
    ]));

    $html = (new WelcomeMail($customer))->render();

    expect($html)
        ->toContain('&lt;script&gt;alert(1)&lt;/script&gt;')
        ->not->toContain('<script>alert(1)</script>');
});

test('a disabled template prevents its email from being sent', function () {
    Mail::fake();

    EmailTemplate::updateOrCreate(['key' => 'welcome'], mailCenterTemplatePayload([
        'is_enabled' => 0,
    ]));

    $this->post(route('register'), [
        'name' => 'عميل جديد',
        'email' => 'disabled-welcome@example.com',
        'password' => 'Password123!',
        'password_confirmation' => 'Password123!',
    ])->assertRedirect('/products');

    Mail::assertNotSent(WelcomeMail::class);
});

test('the password reset email always stays enabled and uses the custom template', function () {
    $admin = mailCenterAdmin();
    $customer = User::factory()->create(['name' => 'سامي كريم']);

    $this->actingAs($admin)
        ->put(route('admin.settings.mail.templates.update', 'password_reset'), mailCenterTemplatePayload([
            'subject' => 'رمز الاستعادة الخاص بك',
            'heading' => 'استعد حسابك',
            'is_enabled' => 0,
        ]))
        ->assertSessionHasNoErrors();

    expect(EmailTemplate::where('key', 'password_reset')->first()->is_enabled)->toBeTrue();

    $this->post(route('logout'));

    $this->post(route('password.email'), ['email' => $customer->email])
        ->assertSessionHasNoErrors();

    $mail = (new ResetPassword('demo-reset-token'))->toMail($customer);

    expect($mail)->toBeInstanceOf(PasswordResetMail::class)
        ->and($mail->hasTo($customer->email))->toBeTrue()
        ->and($mail->render())->toContain('استعد حسابك')
        ->and($mail->render())->toContain($mail->resetUrl);
});

test('changing a status uses its own template subject', function () {
    Mail::fake();

    $admin = mailCenterAdmin();
    $customer = User::factory()->create();
    $order = mailCenterOrder($customer, mailCenterProduct());

    EmailTemplate::updateOrCreate(['key' => 'order_status_shipped'], mailCenterTemplatePayload([
        'subject' => 'شحنتك انطلقت {{order_number}}',
        'heading' => 'شحنتك في الطريق',
    ]));

    $this->actingAs($admin)
        ->patch(route('admin.orders.updateStatus', $order), ['status' => 'shipped'])
        ->assertRedirect();

    Mail::assertSent(OrderStatusChangedMail::class, function (OrderStatusChangedMail $mail) use ($order) {
        return $mail->order->id === $order->id
            && str_contains($mail->render(), 'شحنتك في الطريق');
    });
});

test('the template editor saves custom content and can reset to defaults', function () {
    $admin = mailCenterAdmin();

    $this->actingAs($admin)
        ->put(route('admin.settings.mail.templates.update', 'order_placed'), mailCenterTemplatePayload([
            'subject' => 'طلبك {{order_number}} وصل',
            'subtotal_label' => 'قبل الشحن',
            'shipping_label' => 'أجرة التوصيل',
            'total_label' => 'المطلوب دفعه',
        ]))
        ->assertRedirect(route('admin.settings.mail.templates.edit', 'order_placed'))
        ->assertSessionHasNoErrors();

    $template = EmailTemplate::where('key', 'order_placed')->first();

    expect($template->subject)->toBe('طلبك {{order_number}} وصل')
        ->and($template->subtotal_label)->toBe('قبل الشحن');

    $this->actingAs($admin)
        ->delete(route('admin.settings.mail.templates.reset', 'order_placed'))
        ->assertSessionHas('success');

    expect(EmailTemplate::where('key', 'order_placed')->exists())->toBeFalse();
});

test('the admin can preview any template with demo data', function () {
    $admin = mailCenterAdmin();

    $this->actingAs($admin)
        ->get(route('admin.settings.mail.templates.preview', 'welcome'))
        ->assertOk()
        ->assertSee('عميل تجريبي')
        ->assertSee('dir="rtl"', false);

    $this->actingAs($admin)
        ->get(route('admin.settings.mail.templates.preview', 'order_placed'))
        ->assertOk()
        ->assertSee('ORD-DEMO-1001')
        ->assertSee('حقيبة جلدية أنيقة');
});

test('unknown template keys return not found', function () {
    $admin = mailCenterAdmin();

    $this->actingAs($admin)->get(route('admin.settings.mail.templates.edit', 'missing'))->assertNotFound();
    $this->actingAs($admin)->get(route('admin.settings.mail.templates.preview', 'missing'))->assertNotFound();
});

test('sending a template test delivers the chosen template to the given email', function () {
    Mail::fake();
    $admin = mailCenterAdmin();

    $this->actingAs($admin)
        ->post(route('admin.settings.mail.templates.test', 'welcome'), ['email' => 'preview@example.com'])
        ->assertRedirect()
        ->assertSessionHas('success');

    Mail::assertSent(WelcomeMail::class, fn (WelcomeMail $mail) => $mail->hasTo('preview@example.com'));
});

test('a failed test send shows an error without breaking the page', function () {
    $admin = mailCenterAdmin();

    Mail::shouldReceive('to')->andThrow(new RuntimeException('SMTP down'));

    $this->actingAs($admin)
        ->from(route('admin.settings.mail'))
        ->post(route('admin.settings.mail.test'), ['email' => 'preview@example.com'])
        ->assertRedirect(route('admin.settings.mail'))
        ->assertSessionHas('error');
});

test('the template editor renders field errors next to the fields', function () {
    $admin = mailCenterAdmin();

    $this->actingAs($admin)
        ->from(route('admin.settings.mail.templates.edit', 'welcome'))
        ->put(route('admin.settings.mail.templates.update', 'welcome'), [
            'subject' => '',
            'heading' => '',
        ])
        ->assertSessionHasErrors(['subject', 'heading']);

    $this->actingAs($admin)
        ->followingRedirects()
        ->from(route('admin.settings.mail.templates.edit', 'welcome'))
        ->put(route('admin.settings.mail.templates.update', 'welcome'), [
            'subject' => '',
            'heading' => '',
        ])
        ->assertOk()
        ->assertSee('data-field-error', false);
});
