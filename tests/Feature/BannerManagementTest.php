<?php

use App\Models\Banner;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

function bannerAdmin(): User
{
    $admin = User::factory()->create();
    $admin->forceFill(['role' => 'admin'])->save();

    return $admin;
}

function bannerPayload(array $overrides = []): array
{
    return array_merge([
        'image' => UploadedFile::fake()->image('banner.jpg', 1200, 400),
        'title' => 'عرض الأسبوع الكبير',
        'badge' => 'لفترة محدودة',
        'button_text' => 'تسوق الآن',
        'link_url' => '#products-grid',
        'sort_order' => 10,
        'is_active' => 1,
    ], $overrides);
}

function bannerModel(array $overrides = []): Banner
{
    static $counter = 0;
    $counter++;

    return Banner::create(array_merge([
        'image' => 'banners/banner-' . $counter . '.jpg',
        'title' => 'بانر تجريبي ' . $counter,
        'badge' => null,
        'button_text' => 'اكتشف',
        'link_url' => '/products',
        'sort_order' => 10 + $counter,
        'is_active' => true,
    ], $overrides));
}

test('guests and normal users cannot access banner management', function () {
    $this->get(route('admin.banners.index'))->assertRedirect(route('login'));

    $user = User::factory()->create();
    $banner = bannerModel();

    $this->actingAs($user)->get(route('admin.banners.index'))->assertForbidden();
    $this->actingAs($user)->get(route('admin.banners.create'))->assertForbidden();
    $this->actingAs($user)->get(route('admin.banners.edit', $banner))->assertForbidden();
});

test('the admin can create a banner with an uploaded image', function () {
    Storage::fake('public');
    $admin = bannerAdmin();

    $this->actingAs($admin)
        ->post(route('admin.banners.store'), bannerPayload())
        ->assertRedirect(route('admin.banners.index'))
        ->assertSessionHasNoErrors()
        ->assertSessionHas('success');

    $banner = Banner::where('title', 'عرض الأسبوع الكبير')->first();

    expect($banner)->not->toBeNull()
        ->and($banner->badge)->toBe('لفترة محدودة')
        ->and($banner->button_text)->toBe('تسوق الآن')
        ->and($banner->link_url)->toBe('#products-grid')
        ->and($banner->sort_order)->toBe(10)
        ->and($banner->is_active)->toBeTrue()
        ->and($banner->isLocalImage())->toBeTrue();

    Storage::disk('public')->assertExists($banner->image);

    expect($banner->image_url)->toContain('/storage/banners/');
});

test('creating a banner requires an image and a title', function () {
    $admin = bannerAdmin();

    $this->actingAs($admin)
        ->from(route('admin.banners.create'))
        ->post(route('admin.banners.store'), [
            'title' => '',
            'sort_order' => 1,
        ])
        ->assertRedirect(route('admin.banners.create'))
        ->assertSessionHasErrors(['image', 'title']);
});

test('non image uploads and unsafe links are rejected', function () {
    Storage::fake('public');
    $admin = bannerAdmin();

    $this->actingAs($admin)
        ->from(route('admin.banners.create'))
        ->post(route('admin.banners.store'), bannerPayload([
            'image' => UploadedFile::fake()->create('notes.pdf', 100, 'application/pdf'),
        ]))
        ->assertSessionHasErrors('image');

    $this->actingAs($admin)
        ->from(route('admin.banners.create'))
        ->post(route('admin.banners.store'), bannerPayload([
            'link_url' => 'javascript:alert(1)',
        ]))
        ->assertSessionHasErrors('link_url');
});

test('updating a banner replaces the image and deletes the old file', function () {
    Storage::fake('public');
    Storage::disk('public')->put('banners/old-banner.jpg', 'old-content');

    $admin = bannerAdmin();
    $banner = bannerModel([
        'image' => 'banners/old-banner.jpg',
        'title' => 'العنوان القديم',
    ]);

    $this->actingAs($admin)
        ->put(route('admin.banners.update', $banner), bannerPayload([
            'title' => 'العنوان الجديد',
        ]))
        ->assertRedirect(route('admin.banners.index'))
        ->assertSessionHasNoErrors();

    $banner->refresh();

    expect($banner->title)->toBe('العنوان الجديد')
        ->and($banner->image)->not->toBe('banners/old-banner.jpg');

    Storage::disk('public')->assertMissing('banners/old-banner.jpg');
    Storage::disk('public')->assertExists($banner->image);
});

test('the admin can toggle a banner without deleting it', function () {
    $admin = bannerAdmin();
    $banner = bannerModel(['is_active' => true]);

    $this->actingAs($admin)
        ->patch(route('admin.banners.toggle', $banner))
        ->assertRedirect()
        ->assertSessionHas('success');

    expect($banner->refresh()->is_active)->toBeFalse();

    $this->actingAs($admin)
        ->patch(route('admin.banners.toggle', $banner))
        ->assertRedirect();

    expect($banner->refresh()->is_active)->toBeTrue();
});

test('deleting a banner removes its local image file', function () {
    Storage::fake('public');
    Storage::disk('public')->put('banners/to-delete.jpg', 'content');

    $admin = bannerAdmin();
    $banner = bannerModel(['image' => 'banners/to-delete.jpg']);

    $this->actingAs($admin)
        ->delete(route('admin.banners.destroy', $banner))
        ->assertRedirect(route('admin.banners.index'))
        ->assertSessionHas('success');

    expect(Banner::whereKey($banner->id)->exists())->toBeFalse();
    Storage::disk('public')->assertMissing('banners/to-delete.jpg');
});

test('deleting a banner with an external image does not touch storage', function () {
    $admin = bannerAdmin();
    $banner = bannerModel(['image' => 'https://example.com/banner.jpg']);

    $this->actingAs($admin)
        ->delete(route('admin.banners.destroy', $banner))
        ->assertRedirect(route('admin.banners.index'));

    expect(Banner::whereKey($banner->id)->exists())->toBeFalse()
        ->and($banner->image_url)->toBe('https://example.com/banner.jpg');
});

test('the homepage shows only active banners ordered by sort order', function () {
    bannerModel([
        'title' => 'بانر الأول في الترتيب',
        'sort_order' => 50,
        'is_active' => true,
    ]);
    bannerModel([
        'title' => 'بانر الثاني في الترتيب',
        'sort_order' => 51,
        'is_active' => true,
    ]);
    bannerModel([
        'title' => 'بانر مخفي معطّل',
        'sort_order' => 1,
        'is_active' => false,
    ]);

    $this->get(route('products.index'))
        ->assertOk()
        ->assertSeeInOrder(['بانر الأول في الترتيب', 'بانر الثاني في الترتيب'])
        ->assertDontSee('بانر مخفي معطّل');
});

test('the two default banners are seeded by the migration', function () {
    expect(Banner::where('title', 'تخفيضات تصل إلى 70%')->exists())->toBeTrue()
        ->and(Banner::where('title', 'وصل حديثاً')->exists())->toBeTrue();

    $this->get(route('products.index'))
        ->assertOk()
        ->assertSee('تخفيضات تصل إلى 70%')
        ->assertSee('وصل حديثاً');
});
