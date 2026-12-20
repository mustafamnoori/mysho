<?php

use App\Models\Address;
use App\Models\Order;
use App\Models\Product;
use App\Models\ShippingZone;
use App\Models\User;

function addressZone(): ShippingZone
{
    return ShippingZone::updateOrCreate(
        ['city' => 'بغداد'],
        ['cost' => 5000, 'is_active' => true],
    );
}

function addressProduct(array $attributes = []): Product
{
    static $counter = 0;
    $counter++;

    return Product::create(array_merge([
        'name' => 'منتج عناوين ' . $counter,
        'slug' => 'address-product-' . $counter,
        'price' => 100,
        'stock' => 10,
    ], $attributes));
}

function addressRecord(User $user, array $attributes = []): Address
{
    return Address::create(array_merge([
        'user_id' => $user->id,
        'label' => 'المنزل',
        'recipient_name' => $user->name,
        'phone' => '07700000000',
        'shipping_zone_id' => addressZone()->id,
        'city' => 'بغداد',
        'address' => 'شارع الرشيد، بناية 12',
        'is_default' => false,
    ], $attributes));
}

function addressCart(Product $product, int $quantity = 1): array
{
    return [
        $product->id => [
            'name' => $product->name,
            'price' => (float) $product->price,
            'quantity' => $quantity,
            'image' => null,
        ],
    ];
}

test('guests are redirected from the address book', function () {
    $this->get(route('addresses.index'))->assertRedirect(route('login'));
});

test('the address book page renders saved addresses', function () {
    $user = User::factory()->create();

    addressRecord($user, ['label' => 'العمل', 'is_default' => true]);

    $this->actingAs($user)
        ->get(route('addresses.index'))
        ->assertOk()
        ->assertSee('عناويني')
        ->assertSee('العمل')
        ->assertSee('افتراضي')
        ->assertSee('07700000000');
});

test('the first saved address becomes the default automatically', function () {
    $user = User::factory()->create();
    $zone = addressZone();

    $this->actingAs($user)
        ->post(route('addresses.store'), [
            '_address_form' => 'new',
            'recipient_name' => 'أحمد علي',
            'phone' => '07701234567',
            'shipping_zone_id' => $zone->id,
            'address' => 'شارع 14، منزل 8',
        ])
        ->assertRedirect(route('addresses.index'));

    $address = $user->addresses()->firstOrFail();

    expect($address->is_default)->toBeTrue();
    expect($address->city)->toBe('بغداد');
    expect($address->recipient_name)->toBe('أحمد علي');
});

test('making another address default demotes the previous one', function () {
    $user = User::factory()->create();
    $first = addressRecord($user, ['is_default' => true]);
    $second = addressRecord($user, ['label' => 'العمل']);
    $zone = addressZone();

    $this->actingAs($user)
        ->post(route('addresses.store'), [
            '_address_form' => 'new',
            'label' => 'بيت العائلة',
            'recipient_name' => 'سارة',
            'phone' => '07709999999',
            'shipping_zone_id' => $zone->id,
            'address' => 'الجادرية',
            'is_default' => '1',
        ])
        ->assertRedirect(route('addresses.index'));

    $third = $user->addresses()->where('label', 'بيت العائلة')->firstOrFail();

    expect($first->fresh()->is_default)->toBeFalse();
    expect($second->fresh()->is_default)->toBeFalse();
    expect($third->is_default)->toBeTrue();
    expect($user->addresses()->where('is_default', true)->count())->toBe(1);
});

test('an address can be set as default from its card', function () {
    $user = User::factory()->create();
    $first = addressRecord($user, ['is_default' => true]);
    $second = addressRecord($user, ['label' => 'العمل']);

    $this->actingAs($user)
        ->patch(route('addresses.default', $second))
        ->assertRedirect(route('addresses.index'));

    expect($first->fresh()->is_default)->toBeFalse();
    expect($second->fresh()->is_default)->toBeTrue();
});

test('an address can be updated without losing its default status', function () {
    $user = User::factory()->create();
    $address = addressRecord($user, ['is_default' => true]);
    $zone = addressZone();

    $this->actingAs($user)
        ->put(route('addresses.update', $address), [
            '_address_form' => 'edit-' . $address->id,
            'label' => 'المنزل الجديد',
            'recipient_name' => 'محمد',
            'phone' => '07701112222',
            'shipping_zone_id' => $zone->id,
            'address' => 'الكرادة، شارع 62',
            'is_default' => '1',
        ])
        ->assertRedirect(route('addresses.index'));

    $address->refresh();

    expect($address->label)->toBe('المنزل الجديد')
        ->and($address->recipient_name)->toBe('محمد')
        ->and($address->phone)->toBe('07701112222')
        ->and($address->address)->toBe('الكرادة، شارع 62')
        ->and($address->is_default)->toBeTrue();
});

test('deleting the default address promotes the oldest remaining one', function () {
    $user = User::factory()->create();
    $first = addressRecord($user, ['is_default' => true]);
    $second = addressRecord($user, ['label' => 'العمل']);

    $this->actingAs($user)
        ->delete(route('addresses.destroy', $first))
        ->assertRedirect(route('addresses.index'));

    expect($user->addresses()->count())->toBe(1);
    expect($second->fresh()->is_default)->toBeTrue();
});

test('a customer cannot touch another customer addresses', function () {
    $owner = User::factory()->create();
    $other = User::factory()->create();
    $address = addressRecord($owner, ['is_default' => true]);
    $zone = addressZone();

    $this->actingAs($other)
        ->put(route('addresses.update', $address), [
            '_address_form' => 'edit-' . $address->id,
            'recipient_name' => 'متطفل',
            'phone' => '07700000000',
            'shipping_zone_id' => $zone->id,
            'address' => 'عنوان آخر',
        ])
        ->assertNotFound();

    $this->actingAs($other)->patch(route('addresses.default', $address))->assertNotFound();
    $this->actingAs($other)->delete(route('addresses.destroy', $address))->assertNotFound();

    expect($owner->addresses()->count())->toBe(1);
});

test('the address book limits each customer to ten addresses', function () {
    $user = User::factory()->create();

    for ($i = 1; $i <= 10; $i++) {
        addressRecord($user, ['label' => 'عنوان ' . $i, 'is_default' => $i === 1]);
    }

    $zone = addressZone();

    $this->actingAs($user)
        ->post(route('addresses.store'), [
            '_address_form' => 'new',
            'recipient_name' => 'عنوان إضافي',
            'phone' => '07700000000',
            'shipping_zone_id' => $zone->id,
            'address' => 'شارع جديد',
        ])
        ->assertRedirect(route('addresses.index'))
        ->assertSessionHas('error');

    expect($user->addresses()->count())->toBe(10);
});

test('address validation errors render next to their fields', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->from(route('addresses.index'))
        ->post(route('addresses.store'), ['_address_form' => 'new'])
        ->assertRedirect(route('addresses.index'));

    $this->actingAs($user)
        ->get(route('addresses.index'))
        ->assertOk()
        ->assertSee('data-field-error', false)
        ->assertSee('اسم المستلم مطلوب');
});

test('checkout can use a saved address and copies it into the order', function () {
    $user = User::factory()->create();
    $product = addressProduct(['stock' => 5]);
    $address = addressRecord($user, [
        'recipient_name' => 'أحمد علي',
        'phone' => '07701234567',
        'address' => 'شارع الرشيد، بناية 12',
        'is_default' => true,
    ]);

    $response = $this->actingAs($user)
        ->withSession(['cart' => addressCart($product)])
        ->post(route('checkout.store'), [
            'address_id' => $address->id,
        ]);

    $order = Order::where('user_id', $user->id)->firstOrFail();
    $snapshot = $order->shipping_address;

    $response->assertRedirect(route('checkout.success', $order->id));

    expect($snapshot['name'])->toBe('أحمد علي')
        ->and($snapshot['phone'])->toBe('07701234567')
        ->and($snapshot['city'])->toBe('بغداد')
        ->and($snapshot['address'])->toBe('شارع الرشيد، بناية 12');

    expect((float) $order->shipping_cost)->toBe(5000.0);
    expect((float) $order->total)->toBe(5100.0);
    expect($product->fresh()->stock)->toBe(4);
});

test('checkout saves a new manual address when requested', function () {
    $user = User::factory()->create();
    $product = addressProduct(['stock' => 5]);
    $zone = addressZone();

    $this->actingAs($user)
        ->withSession(['cart' => addressCart($product, 2)])
        ->post(route('checkout.store'), [
            'name' => 'علي حسن',
            'phone' => '07708887777',
            'shipping_zone_id' => $zone->id,
            'address' => 'حي الجامعة، شارع 20',
            'save_address' => '1',
            'label' => 'العمل',
        ])
        ->assertRedirect();

    $address = $user->addresses()->firstOrFail();

    expect($address->label)->toBe('العمل')
        ->and($address->recipient_name)->toBe('علي حسن')
        ->and($address->phone)->toBe('07708887777')
        ->and($address->address)->toBe('حي الجامعة، شارع 20')
        ->and($address->city)->toBe('بغداد')
        ->and($address->is_default)->toBeTrue();
});

test('checkout does not save an address unless the customer asks', function () {
    $user = User::factory()->create();
    $product = addressProduct(['stock' => 5]);
    $zone = addressZone();

    $this->actingAs($user)
        ->withSession(['cart' => addressCart($product)])
        ->post(route('checkout.store'), [
            'name' => $user->name,
            'phone' => '07700000000',
            'shipping_zone_id' => $zone->id,
            'address' => 'عنوان لمرة واحدة',
        ])
        ->assertRedirect();

    expect($user->addresses()->count())->toBe(0);
});

test('checkout rejects another customer address', function () {
    $owner = User::factory()->create();
    $other = User::factory()->create();
    $product = addressProduct(['stock' => 5]);
    $address = addressRecord($owner, ['is_default' => true]);

    $this->actingAs($other)
        ->withSession(['cart' => addressCart($product)])
        ->post(route('checkout.store'), ['address_id' => $address->id])
        ->assertSessionHasErrors('address_id');

    expect(Order::where('user_id', $other->id)->count())->toBe(0);
});
