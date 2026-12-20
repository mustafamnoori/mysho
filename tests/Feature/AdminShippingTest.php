<?php

use App\Models\ShippingZone;
use App\Models\User;

function createAdminUser(): User
{
    $user = User::factory()->create();
    $user->forceFill(['role' => 'admin'])->save();

    return $user;
}

test('admin can add a shipping zone', function () {
    $admin = createAdminUser();

    $response = $this->actingAs($admin)->post(route('admin.shipping.store'), [
        'city' => 'محافظة اختبار',
        'cost' => 9000,
    ]);

    $response->assertRedirect();
    $response->assertSessionHas('success');
    $this->assertDatabaseHas('shipping_zones', [
        'city' => 'محافظة اختبار',
        'cost' => 9000,
        'is_active' => true,
    ]);
});

test('admin can update a shipping zone', function () {
    $admin = createAdminUser();
    $zone = ShippingZone::where('city', 'بغداد')->first();

    $response = $this->actingAs($admin)->patch(route('admin.shipping.update', $zone), [
        'city' => 'بغداد المركز',
        'cost' => 6000,
        'is_active' => 1,
    ]);

    $response->assertRedirect();
    $zone->refresh();

    expect($zone->city)->toBe('بغداد المركز')
        ->and((float) $zone->cost)->toBe(6000.0)
        ->and($zone->is_active)->toBeTrue();
});
