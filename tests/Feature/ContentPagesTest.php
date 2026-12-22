<?php

use App\Mail\ContactMessageMail;
use App\Models\ContactMessage;
use App\Models\ContentPage;
use App\Models\Faq;
use App\Models\SeoSetting;
use App\Models\User;
use App\Models\WhatsAppMessage;
use App\Models\WhatsAppSetting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;

uses(RefreshDatabase::class);

function contentAdmin(): User
{
    $admin = User::factory()->create();
    $admin->forceFill(['role' => 'admin'])->save();

    return $admin;
}

function contentPage(array $attributes = []): ContentPage
{
    static $counter = 0;
    $counter++;

    return ContentPage::create(array_merge([
        'slug' => 'content-test-page-' . $counter,
        'title' => 'صفحة اختبار ' . $counter,
        'content' => '## عنوان تجريبي',
        'is_published' => true,
        'show_in_footer' => true,
        'sort_order' => 100 + $counter,
    ], $attributes));
}

/**
 * @return array<int, array<string, mixed>>
 */
function contentJsonLdGraph(string $html): array
{
    preg_match_all('/<script type="application\/ld\+json"[^>]*>(.*?)<\/script>/s', $html, $matches);

    expect($matches[1])->not->toBeEmpty();

    $nodes = [];

    foreach ($matches[1] as $json) {
        $decoded = json_decode($json, true);

        expect(json_last_error())->toBe(JSON_ERROR_NONE)
            ->and($decoded)->toBeArray()
            ->and($decoded['@context'] ?? null)->toBe('https://schema.org')
            ->and($decoded['@graph'] ?? null)->toBeArray();

        foreach ($decoded['@graph'] as $node) {
            $nodes[] = $node;
        }
    }

    return $nodes;
}

/**
 * @param  array<int, array<string, mixed>>  $graph
 * @return array<int, array<string, mixed>>
 */
function contentNodesOfType(array $graph, string $type): array
{
    return array_values(array_filter(
        $graph,
        fn (array $node) => ($node['@type'] ?? null) === $type
    ));
}

function contactPayload(array $overrides = []): array
{
    return array_merge([
        'name' => 'أحمد محمد',
        'email' => 'ahmed@example.com',
        'phone' => '07701234567',
        'subject' => 'استفسار عن طلب',
        'message' => 'مرحباً، أريد معرفة موعد توصيل طلبي رقم 1001.',
        'contact_form' => '1',
    ], $overrides);
}

test('default content pages and faqs are seeded and rendered publicly', function () {
    expect(ContentPage::query()->count())->toBe(8)
        ->and(ContentPage::query()->where('slug', 'about')->exists())->toBeTrue()
        ->and(Faq::query()->count())->toBe(6);

    $aboutHtml = $this->get('/about')->assertOk()->getContent();

    expect($aboutHtml)
        ->toContain('<title>من نحن | متجري</title>')
        ->toContain('<meta name="robots" content="index, follow">')
        ->toContain('<link rel="canonical" href="' . route('pages.show', 'about') . '">')
        ->toContain('content-markdown');

    $aboutGraph = contentJsonLdGraph($aboutHtml);

    expect(contentNodesOfType($aboutGraph, 'AboutPage'))->toHaveCount(1)
        ->and(contentNodesOfType($aboutGraph, 'BreadcrumbList'))->toHaveCount(1)
        ->and(contentNodesOfType($aboutGraph, 'OnlineStore'))->toHaveCount(1)
        ->and(contentNodesOfType($aboutGraph, 'WebSite'))->toHaveCount(1);

    $faqHtml = $this->get('/faq')->assertOk()->getContent();
    $faqGraph = contentJsonLdGraph($faqHtml);
    $faqPage = contentNodesOfType($faqGraph, 'FAQPage');

    expect($faqPage)->toHaveCount(1)
        ->and($faqPage[0]['mainEntity'])->toHaveCount(6)
        ->and($faqPage[0]['mainEntity'][0]['@type'])->toBe('Question');

    $firstFaq = Faq::query()->ordered()->firstOrFail();

    expect($faqHtml)
        ->toContain($firstFaq->question)
        ->toContain('نعم');

    $this->get('/shipping-policy')->assertOk()->assertSee('WebPage', false);
    $this->get('/contact')->assertOk()->assertSee('name="website"', false);
});

test('unpublished and unknown content pages return 404', function () {
    $page = contentPage([
        'slug' => 'hidden-content-page',
        'title' => 'صفحة مخفية',
        'is_published' => false,
    ]);

    $this->get('/hidden-content-page')->assertNotFound();
    $this->get('/no-such-page-xyz')->assertNotFound();

    $page->update(['is_published' => true]);

    $this->get('/hidden-content-page')->assertOk()->assertSee('صفحة مخفية');
});

test('store footer lists only published pages marked for footer', function () {
    $visible = contentPage([
        'slug' => 'footer-visible',
        'title' => 'رابط فوتر ظاهر',
        'is_published' => true,
        'show_in_footer' => true,
        'sort_order' => 50,
    ]);
    $hiddenFromFooter = contentPage([
        'slug' => 'footer-hidden',
        'title' => 'رابط فوتر مخفي',
        'is_published' => true,
        'show_in_footer' => false,
    ]);
    $draft = contentPage([
        'slug' => 'footer-draft',
        'title' => 'رابط فوتر مسودة',
        'is_published' => false,
        'show_in_footer' => true,
    ]);

    $html = $this->get('/about')->assertOk()->getContent();

    expect($html)
        ->toContain('روابط مهمة')
        ->toContain('رابط فوتر ظاهر')
        ->toContain('href="' . route('pages.show', $visible->slug) . '"')
        ->not->toContain('href="' . route('pages.show', $hiddenFromFooter->slug) . '"')
        ->not->toContain('href="' . route('pages.show', $draft->slug) . '"');
});

test('contact page shows contact details from settings and footer', function () {
    SeoSetting::query()->delete();
    SeoSetting::create(array_merge(SeoSetting::defaults(), [
        'contact_phone' => '07701234567',
        'contact_email' => 'support@shop.test',
        'social_facebook' => 'https://facebook.com/myshop',
        'social_instagram' => 'https://instagram.com/myshop',
        'social_tiktok' => 'https://tiktok.com/@myshop',
    ]));

    $contactHtml = $this->get('/contact')->assertOk()->getContent();

    expect($contactHtml)
        ->toContain('07701234567')
        ->toContain('mailto:support@shop.test')
        ->toContain('https://facebook.com/myshop')
        ->toContain('https://instagram.com/myshop')
        ->toContain('https://tiktok.com/@myshop')
        ->toContain('action="' . route('contact.store') . '"')
        ->toContain('name="website"');

    $aboutHtml = $this->get('/about')->assertOk()->getContent();

    expect($aboutHtml)
        ->toContain('07701234567')
        ->toContain('mailto:support@shop.test');
});

test('contact form stores message and notifies admin by email and whatsapp', function () {
    Mail::fake();
    Http::fake([
        'api.ultramsg.com/*' => Http::response(['sent' => true, 'id' => 'msg-1'], 200),
    ]);

    SeoSetting::query()->delete();
    SeoSetting::create(array_merge(SeoSetting::defaults(), [
        'contact_email' => 'support@shop.test',
    ]));

    WhatsAppSetting::query()->delete();
    WhatsAppSetting::create([
        'provider' => 'ultramsg',
        'instance_id' => 'instance12345',
        'instance_token' => 'ultra-token-secret',
        'country_code' => '964',
        'admin_phone' => '9647701112233',
        'low_stock_threshold' => 5,
        'store_name' => 'متجر التجربة',
        'is_enabled' => true,
    ]);

    $this->post(route('contact.store'), contactPayload())
        ->assertRedirect(route('pages.show', 'contact') . '#contact-form')
        ->assertSessionHasNoErrors()
        ->assertSessionHas('success');

    $message = ContactMessage::query()->firstOrFail();

    expect($message->name)->toBe('أحمد محمد')
        ->and($message->email)->toBe('ahmed@example.com')
        ->and($message->phone)->toBe('07701234567')
        ->and($message->subject)->toBe('استفسار عن طلب')
        ->and($message->is_read)->toBeFalse();

    Mail::assertSent(ContactMessageMail::class, function (ContactMessageMail $mail) {
        return $mail->hasTo('support@shop.test')
            && $mail->contactMessage->email === 'ahmed@example.com'
            && $mail->contactMessage->subject === 'استفسار عن طلب';
    });

    expect(WhatsAppMessage::query()
        ->where('template_key', 'admin_contact_message')
        ->where('recipient', '9647701112233')
        ->where('status', 'sent')
        ->count())->toBe(1);
});

test('contact form validates fields and renders errors and toast', function () {
    Mail::fake();

    $response = $this->followingRedirects()
        ->from(route('pages.show', 'contact'))
        ->post(route('contact.store'), [
            'name' => '',
            'email' => 'not-an-email',
            'phone' => 'abc',
            'subject' => '',
            'message' => 'قصيرة',
            'contact_form' => '1',
        ]);

    $response->assertOk()
        ->assertSee('يرجى إدخال الاسم.')
        ->assertSee('يرجى إدخال بريد إلكتروني صحيح.')
        ->assertSee('يرجى إدخال رقم هاتف صحيح')
        ->assertSee('نص الرسالة قصير جداً')
        ->assertSee('data-toast-stack', false);

    expect(ContactMessage::query()->count())->toBe(0);
    Mail::assertNothingSent();

    preg_match('/<div data-auth-modal[^>]*>/s', $response->getContent(), $modalTag);
    expect($modalTag[0] ?? '')->toContain('hidden');
});

test('contact form honeypot silently ignores bots', function () {
    Mail::fake();

    $this->post(route('contact.store'), contactPayload([
        'website' => 'https://spam.example',
    ]))
        ->assertRedirect(route('pages.show', 'contact') . '#contact-form')
        ->assertSessionHas('success');

    expect(ContactMessage::query()->count())->toBe(0);
    Mail::assertNothingSent();
});

test('contact form is throttled to five submissions per minute', function () {
    Mail::fake();

    for ($i = 0; $i < 5; $i++) {
        $this->post(route('contact.store'), contactPayload([
            'email' => 'guest' . $i . '@example.com',
        ]))->assertRedirect(route('pages.show', 'contact') . '#contact-form');
    }

    $this->post(route('contact.store'), contactPayload([
        'email' => 'guest-final@example.com',
    ]))->assertStatus(429);

    expect(ContactMessage::query()->count())->toBe(5);
});

test('guests and non-admin users cannot manage content pages', function () {
    $user = User::factory()->create();

    $this->get(route('admin.pages.index'))->assertRedirect(route('login'));
    $this->actingAs($user)->get(route('admin.pages.index'))->assertForbidden();
    $this->actingAs($user)->get(route('admin.faqs.index'))->assertForbidden();
    $this->actingAs($user)->get(route('admin.messages.index'))->assertForbidden();
});

test('admin can create update and delete content pages with sanitized markdown', function () {
    $admin = contentAdmin();

    $this->actingAs($admin)
        ->get(route('admin.pages.index'))
        ->assertOk()
        ->assertSee('من نحن')
        ->assertSee('صفحة جديدة');

    $this->actingAs($admin)
        ->get(route('admin.pages.create'))
        ->assertOk()
        ->assertSee('name="content"', false);

    $this->actingAs($admin)
        ->post(route('admin.pages.store'), [
            'title' => 'صفحة تجريبية',
            'slug' => 'test-page',
            'meta_title' => 'عنوان تجريبي',
            'meta_description' => 'وصف تجريبي',
            'content' => "## مرحباً\n\n<script>alert(1)</script>\n\n- عنصر أول",
            'sort_order' => 25,
            'is_published' => 1,
            'show_in_footer' => 1,
        ])
        ->assertRedirect(route('admin.pages.index'))
        ->assertSessionHasNoErrors();

    $page = ContentPage::query()->where('slug', 'test-page')->firstOrFail();

    expect($page->title)->toBe('صفحة تجريبية')
        ->and($page->is_published)->toBeTrue()
        ->and($page->show_in_footer)->toBeTrue();

    $html = $this->get('/test-page')->assertOk()->getContent();

    expect($html)
        ->toContain('صفحة تجريبية')
        ->toContain('<h2>مرحباً</h2>')
        ->toContain('<li>عنصر أول</li>')
        ->not->toContain('<script>alert(1)</script>');

    $this->actingAs($admin)
        ->from(route('admin.pages.create'))
        ->post(route('admin.pages.store'), [
            'title' => 'صفحة مكررة',
            'slug' => 'test-page',
            'is_published' => 1,
            'show_in_footer' => 1,
        ])
        ->assertRedirect(route('admin.pages.create'))
        ->assertSessionHasErrors('slug');

    $this->actingAs($admin)
        ->from(route('admin.pages.create'))
        ->post(route('admin.pages.store'), [
            'title' => 'صفحة محجوزة',
            'slug' => 'login',
            'is_published' => 1,
            'show_in_footer' => 1,
        ])
        ->assertRedirect(route('admin.pages.create'))
        ->assertSessionHasErrors('slug');

    $this->actingAs($admin)
        ->post(route('admin.pages.store'), [
            'title' => 'صفحة بدون رابط',
            'slug' => '',
            'is_published' => 1,
            'show_in_footer' => 0,
        ])
        ->assertRedirect(route('admin.pages.index'))
        ->assertSessionHasNoErrors();

    $autoSlugPage = ContentPage::query()->where('title', 'صفحة بدون رابط')->firstOrFail();
    expect($autoSlugPage->slug)->not->toBe('');

    $this->actingAs($admin)
        ->get(route('admin.pages.edit', $page))
        ->assertOk()
        ->assertSee('صفحة تجريبية');

    $this->actingAs($admin)
        ->put(route('admin.pages.update', $page), [
            'title' => 'صفحة محدثة',
            'slug' => 'test-page-updated',
            'content' => '## عنوان محدث',
            'sort_order' => 5,
            'is_published' => 0,
            'show_in_footer' => 0,
        ])
        ->assertRedirect(route('admin.pages.index'))
        ->assertSessionHasNoErrors();

    $page->refresh();

    expect($page->slug)->toBe('test-page-updated')
        ->and($page->title)->toBe('صفحة محدثة')
        ->and($page->is_published)->toBeFalse();

    $this->get('/test-page-updated')->assertNotFound();
    $this->get('/test-page')->assertNotFound();

    $this->actingAs($admin)
        ->delete(route('admin.pages.destroy', $page))
        ->assertRedirect(route('admin.pages.index'));

    expect(ContentPage::query()->where('slug', 'test-page-updated')->exists())->toBeFalse();
});

test('admin can manage faqs and they appear in faq page and schema', function () {
    $admin = contentAdmin();

    $this->actingAs($admin)
        ->get(route('admin.faqs.index'))
        ->assertOk()
        ->assertSee('كم تستغرق مدة التوصيل؟');

    $this->actingAs($admin)
        ->get(route('admin.faqs.create'))
        ->assertOk()
        ->assertSee('name="question"', false);

    $this->actingAs($admin)
        ->post(route('admin.faqs.store'), [
            'question' => 'هل يوجد توصيل مجاني؟',
            'answer' => 'نعم، ضمن العروض الترويجية المحددة.',
            'sort_order' => 20,
            'is_published' => 1,
        ])
        ->assertRedirect(route('admin.faqs.index'))
        ->assertSessionHasNoErrors();

    $faq = Faq::query()->where('question', 'هل يوجد توصيل مجاني؟')->firstOrFail();

    $faqHtml = $this->get('/faq')->assertOk()->getContent();

    expect($faqHtml)
        ->toContain('هل يوجد توصيل مجاني؟')
        ->toContain('نعم، ضمن العروض الترويجية المحددة.');

    $graph = contentJsonLdGraph($faqHtml);
    $faqPage = contentNodesOfType($graph, 'FAQPage')[0];
    $questions = collect($faqPage['mainEntity'])->pluck('name')->all();

    expect($questions)->toContain('هل يوجد توصيل مجاني؟');

    $this->actingAs($admin)
        ->get(route('admin.faqs.edit', $faq))
        ->assertOk()
        ->assertSee('هل يوجد توصيل مجاني؟');

    $this->actingAs($admin)
        ->put(route('admin.faqs.update', $faq), [
            'question' => 'سؤال محدث',
            'answer' => 'إجابة محدثة',
            'sort_order' => 21,
            'is_published' => 0,
        ])
        ->assertRedirect(route('admin.faqs.index'))
        ->assertSessionHasNoErrors();

    $this->get('/faq')->assertOk()->assertDontSee('سؤال محدث');

    $this->actingAs($admin)
        ->delete(route('admin.faqs.destroy', $faq))
        ->assertRedirect(route('admin.faqs.index'));

    expect(Faq::query()->where('question', 'سؤال محدث')->exists())->toBeFalse();
});

test('admin can read mark and delete contact messages', function () {
    $admin = contentAdmin();

    $first = ContactMessage::create([
        'name' => 'سارة علي',
        'email' => 'sara@example.com',
        'phone' => '07801112233',
        'subject' => 'رسالة أولى',
        'message' => 'نص الرسالة التجريبية الأولى.',
        'is_read' => false,
    ]);

    $second = ContactMessage::create([
        'name' => 'علي حسن',
        'email' => 'ali@example.com',
        'subject' => 'رسالة ثانية',
        'message' => 'نص الرسالة الثانية.',
        'is_read' => true,
    ]);

    $this->actingAs($admin)
        ->get(route('admin.messages.index'))
        ->assertOk()
        ->assertSee('رسالة أولى')
        ->assertSee('جديدة');

    $this->actingAs($admin)
        ->get(route('admin.messages.show', $first))
        ->assertOk()
        ->assertSee('نص الرسالة التجريبية الأولى.')
        ->assertSee('sara@example.com');

    $this->actingAs($admin)
        ->patch(route('admin.messages.read', $first))
        ->assertRedirect();

    expect($first->refresh()->is_read)->toBeTrue();

    $third = ContactMessage::create([
        'name' => 'منى كريم',
        'email' => 'mona@example.com',
        'subject' => 'رسالة ثالثة',
        'message' => 'نص الرسالة الثالثة.',
        'is_read' => false,
    ]);

    $this->actingAs($admin)
        ->get(route('admin.messages.index', ['filter' => 'unread']))
        ->assertOk()
        ->assertSee('رسالة ثالثة')
        ->assertDontSee('رسالة أولى');

    $this->actingAs($admin)
        ->post(route('admin.messages.markAllRead'))
        ->assertRedirect();

    expect(ContactMessage::query()->where('is_read', false)->count())->toBe(0)
        ->and($third->refresh()->is_read)->toBeTrue()
        ->and($second->refresh()->is_read)->toBeTrue();

    $this->actingAs($admin)
        ->delete(route('admin.messages.destroy', $first))
        ->assertRedirect(route('admin.messages.index'));

    expect(ContactMessage::query()->find($first->id))->toBeNull();
});
