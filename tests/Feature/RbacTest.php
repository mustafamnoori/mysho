<?php

use App\Models\ActivityLog;
use App\Models\User;

function rbacAdmin(): User
{
    $admin = User::factory()->create();
    $admin->forceFill(['role' => User::ROLE_ADMIN])->save();

    return $admin;
}

function rbacStaff(string $role, ?array $permissions = null): User
{
    $user = User::factory()->create();
    $user->forceFill([
        'role' => $role,
        'permissions' => $permissions,
        'is_active' => true,
    ])->save();

    return $user;
}

test('guests and customers cannot access the admin panel', function () {
    $this->get(route('admin.dashboard'))->assertRedirect(route('login'));

    $customer = User::factory()->create();
    $this->actingAs($customer)->get(route('admin.dashboard'))->assertForbidden();
    $this->actingAs($customer)->get(route('admin.orders.index'))->assertForbidden();
});

test('orders staff can access orders only and sidebar hides forbidden sections', function () {
    $staff = rbacStaff(User::ROLE_ORDERS);

    $response = $this->actingAs($staff)->get(route('admin.dashboard'));
    $response->assertOk()
        ->assertSee(route('admin.orders.index'), false)
        ->assertDontSee(route('admin.products.index'), false)
        ->assertDontSee(route('admin.coupons.index'), false)
        ->assertDontSee(route('admin.staff.index'), false)
        ->assertSee('موظف طلبات');

    $this->actingAs($staff)->get(route('admin.orders.index'))->assertOk();
    $this->actingAs($staff)->get(route('admin.products.index'))->assertForbidden();
    $this->actingAs($staff)->get(route('admin.coupons.index'))->assertForbidden();
    $this->actingAs($staff)->get(route('admin.staff.index'))->assertForbidden();
    $this->actingAs($staff)->get(route('admin.reports.index'))->assertForbidden();
});

test('inventory staff can manage catalog but not orders or coupons', function () {
    $staff = rbacStaff(User::ROLE_INVENTORY);

    $this->actingAs($staff)->get(route('admin.products.index'))->assertOk();
    $this->actingAs($staff)->get(route('admin.categories.index'))->assertOk();
    $this->actingAs($staff)->get(route('admin.products.create'))->assertOk();
    $this->actingAs($staff)->get(route('admin.orders.index'))->assertForbidden();
    $this->actingAs($staff)->get(route('admin.coupons.index'))->assertForbidden();
    $this->actingAs($staff)->get(route('admin.shipping.index'))->assertForbidden();
});

test('content manager can access content sections but not staff or orders', function () {
    $staff = rbacStaff(User::ROLE_CONTENT);

    $this->actingAs($staff)->get(route('admin.banners.index'))->assertOk();
    $this->actingAs($staff)->get(route('admin.pages.index'))->assertOk();
    $this->actingAs($staff)->get(route('admin.faqs.index'))->assertOk();
    $this->actingAs($staff)->get(route('admin.messages.index'))->assertOk();
    $this->actingAs($staff)->get(route('admin.settings.seo'))->assertOk();
    $this->actingAs($staff)->get(route('admin.orders.index'))->assertForbidden();
    $this->actingAs($staff)->get(route('admin.staff.index'))->assertForbidden();
});

test('custom permissions override role defaults and manage implies view', function () {
    $staff = rbacStaff(User::ROLE_ORDERS, ['coupons.manage']);

    expect($staff->hasPermission('coupons.manage'))->toBeTrue()
        ->and($staff->hasPermission('coupons.view'))->toBeTrue()
        ->and($staff->hasPermission('orders.view'))->toBeFalse();

    $this->actingAs($staff)->get(route('admin.coupons.index'))->assertOk();
    $this->actingAs($staff)->get(route('admin.coupons.create'))->assertOk();
    $this->actingAs($staff)->get(route('admin.orders.index'))->assertForbidden();
});

test('admin can create staff with default or custom role permissions', function () {
    $admin = rbacAdmin();

    $this->actingAs($admin)->get(route('admin.staff.index'))->assertOk()->assertSee('الموظفون والصلاحيات');
    $this->actingAs($admin)->get(route('admin.staff.create'))->assertOk();

    $this->actingAs($admin)->post(route('admin.staff.store'), [
        'name' => 'موظف الطلبات',
        'email' => 'orders@example.com',
        'phone' => '07700000001',
        'password' => 'password123',
        'password_confirmation' => 'password123',
        'role' => User::ROLE_ORDERS,
        'is_active' => '1',
    ])->assertRedirect(route('admin.staff.index'));

    $defaultStaff = User::where('email', 'orders@example.com')->firstOrFail();
    expect($defaultStaff->role)->toBe(User::ROLE_ORDERS)
        ->and($defaultStaff->permissions)->toBeNull()
        ->and($defaultStaff->hasPermission('orders.manage'))->toBeTrue()
        ->and($defaultStaff->hasPermission('products.view'))->toBeFalse();

    $this->actingAs($admin)->post(route('admin.staff.store'), [
        'name' => 'موظف مخصص',
        'email' => 'custom@example.com',
        'password' => 'password123',
        'password_confirmation' => 'password123',
        'role' => User::ROLE_ORDERS,
        'is_active' => '1',
        'permissions_submitted' => '1',
        'permissions' => ['products.view', 'coupons.view'],
    ])->assertRedirect(route('admin.staff.index'));

    $customStaff = User::where('email', 'custom@example.com')->firstOrFail();
    expect($customStaff->usesCustomPermissions())->toBeTrue()
        ->and($customStaff->effectivePermissions())->toBe(['products.view', 'coupons.view'])
        ->and($customStaff->hasPermission('orders.view'))->toBeFalse();

    expect(ActivityLog::where('subject_type', User::class)->where('action', 'created')->count())->toBe(2);
});

test('admin only permissions cannot be granted to employees', function () {
    $admin = rbacAdmin();

    $this->actingAs($admin)->post(route('admin.staff.store'), [
        'name' => 'موظف',
        'email' => 'bad@example.com',
        'password' => 'password123',
        'password_confirmation' => 'password123',
        'role' => User::ROLE_ORDERS,
        'is_active' => '1',
        'permissions_submitted' => '1',
        'permissions' => ['staff.manage'],
    ])->assertSessionHasErrors('permissions.0');

    expect(User::where('email', 'bad@example.com')->exists())->toBeFalse();

    $staff = rbacStaff(User::ROLE_ORDERS, ['staff.manage']);
    expect($staff->hasPermission('staff.manage'))->toBeFalse();
    $this->actingAs($staff)->get(route('admin.staff.index'))->assertForbidden();
});

test('admin can update, toggle and delete staff accounts', function () {
    $admin = rbacAdmin();
    $staff = rbacStaff(User::ROLE_ORDERS);

    $this->actingAs($admin)->get(route('admin.staff.edit', $staff))->assertOk();

    $this->actingAs($admin)->put(route('admin.staff.update', $staff), [
        'name' => 'اسم محدث',
        'email' => $staff->email,
        'role' => User::ROLE_INVENTORY,
        'is_active' => '1',
        'permissions_submitted' => '1',
        'permissions' => ['products.view'],
    ])->assertRedirect(route('admin.staff.index'));

    $staff->refresh();
    expect($staff->name)->toBe('اسم محدث')
        ->and($staff->role)->toBe(User::ROLE_INVENTORY)
        ->and($staff->effectivePermissions())->toBe(['products.view']);

    $this->actingAs($admin)->patch(route('admin.staff.toggle', $staff))->assertRedirect();
    expect($staff->fresh()->is_active)->toBeFalse();

    $this->actingAs($admin)->delete(route('admin.staff.destroy', $staff))->assertRedirect(route('admin.staff.index'));
    expect(User::find($staff->id))->toBeNull();
});

test('admin cannot demote, deactivate or delete their own account', function () {
    $admin = rbacAdmin();

    $this->actingAs($admin)->put(route('admin.staff.update', $admin), [
        'name' => $admin->name,
        'email' => $admin->email,
        'role' => User::ROLE_ORDERS,
        'is_active' => '1',
        'permissions_submitted' => '1',
    ])->assertSessionHasErrors('role');

    $this->actingAs($admin)->put(route('admin.staff.update', $admin), [
        'name' => $admin->name,
        'email' => $admin->email,
        'role' => User::ROLE_ADMIN,
        'is_active' => '0',
    ])->assertSessionHasErrors('is_active');

    $this->actingAs($admin)->patch(route('admin.staff.toggle', $admin))
        ->assertRedirect()
        ->assertSessionHas('error');

    $this->actingAs($admin)->delete(route('admin.staff.destroy', $admin))
        ->assertRedirect()
        ->assertSessionHas('error');

    expect($admin->fresh()->role)->toBe(User::ROLE_ADMIN)
        ->and($admin->fresh()->is_active)->toBeTrue();
});

test('deactivated staff cannot log in or access the admin panel', function () {
    $staff = rbacStaff(User::ROLE_ORDERS);
    $staff->forceFill(['is_active' => false, 'password' => 'password123'])->save();

    $this->post(route('login'), [
        'email' => $staff->email,
        'password' => 'password123',
    ])->assertSessionHasErrors('email');

    $this->assertGuest();
    $this->actingAs($staff)->get(route('admin.dashboard'))->assertForbidden();
});

test('staff routes reject customers as 404', function () {
    $admin = rbacAdmin();
    $customer = User::factory()->create();

    $this->actingAs($admin)->get(route('admin.staff.edit', $customer))->assertNotFound();
    $this->actingAs($admin)->delete(route('admin.staff.destroy', $customer))->assertNotFound();
    expect(User::find($customer->id))->not->toBeNull();
});
