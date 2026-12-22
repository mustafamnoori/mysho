<?php

use App\Models\ActivityLog;
use App\Models\Role;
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
        ->assertDontSee(route('admin.roles.index'), false)
        ->assertSee('موظف طلبات');

    $this->actingAs($staff)->get(route('admin.orders.index'))->assertOk();
    $this->actingAs($staff)->get(route('admin.products.index'))->assertForbidden();
    $this->actingAs($staff)->get(route('admin.coupons.index'))->assertForbidden();
    $this->actingAs($staff)->get(route('admin.staff.index'))->assertForbidden();
    $this->actingAs($staff)->get(route('admin.roles.index'))->assertForbidden();
    $this->actingAs($staff)->get(route('admin.roles.create'))->assertForbidden();
    $this->actingAs($staff)->post(route('admin.roles.store'), [
        'key' => 'fake_role',
        'label' => 'دور وهمي',
    ])->assertForbidden();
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
    $this->actingAs($staff)->get(route('admin.roles.index'))->assertForbidden();
});

test('granular permissions control each action separately', function () {
    $productsViewer = rbacStaff(User::ROLE_ORDERS, ['products.view']);

    expect($productsViewer->hasPermission('products.view'))->toBeTrue()
        ->and($productsViewer->hasPermission('products.create'))->toBeFalse()
        ->and($productsViewer->hasPermission('products.edit'))->toBeFalse()
        ->and($productsViewer->hasPermission('products.delete'))->toBeFalse();

    $this->actingAs($productsViewer)->get(route('admin.products.index'))->assertOk();
    $this->actingAs($productsViewer)->get(route('admin.products.create'))->assertForbidden();
    $this->actingAs($productsViewer)->get(route('admin.categories.index'))->assertForbidden();

    $messagesViewer = rbacStaff(User::ROLE_ORDERS, ['messages.view']);

    $this->actingAs($messagesViewer)->get(route('admin.messages.index'))->assertOk();
    $this->actingAs($messagesViewer)->post(route('admin.messages.markAllRead'))->assertForbidden();
    $this->actingAs($messagesViewer)->get(route('admin.settings.seo'))->assertForbidden();

    $ordersViewer = rbacStaff(User::ROLE_ORDERS, ['orders.view']);

    $this->actingAs($ordersViewer)->get(route('admin.orders.index'))->assertOk();
    $this->actingAs($ordersViewer)->post(route('admin.orders.markAllRead'))->assertForbidden();
});

test('custom permissions override role defaults, imply view and expand legacy keys', function () {
    $staff = rbacStaff(User::ROLE_ORDERS, ['coupons.manage']);

    expect($staff->hasPermission('coupons.manage'))->toBeTrue()
        ->and($staff->hasPermission('coupons.view'))->toBeTrue()
        ->and($staff->hasPermission('coupons.create'))->toBeTrue()
        ->and($staff->hasPermission('coupons.edit'))->toBeTrue()
        ->and($staff->hasPermission('coupons.delete'))->toBeTrue()
        ->and($staff->hasPermission('orders.view'))->toBeFalse();

    $this->actingAs($staff)->get(route('admin.coupons.index'))->assertOk();
    $this->actingAs($staff)->get(route('admin.coupons.create'))->assertOk();
    $this->actingAs($staff)->get(route('admin.orders.index'))->assertForbidden();

    $editOnly = rbacStaff(User::ROLE_ORDERS, ['products.edit']);

    expect($editOnly->effectivePermissions())->toContain('products.edit', 'products.view')
        ->and($editOnly->hasPermission('products.delete'))->toBeFalse()
        ->and($editOnly->hasPermission('products.create'))->toBeFalse();
});

test('admin can create staff with default or custom role permissions', function () {
    $admin = rbacAdmin();

    $this->actingAs($admin)->get(route('admin.staff.index'))->assertOk()->assertSee('الموظفون والصلاحيات');
    $this->actingAs($admin)->get(route('admin.staff.create'))->assertOk();
    $this->actingAs($admin)->get(route('admin.roles.index'))->assertOk()->assertSee('الأدوار والصلاحيات');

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
        ->and($defaultStaff->hasPermission('orders.view'))->toBeTrue()
        ->and($defaultStaff->hasPermission('orders.update_status'))->toBeTrue()
        ->and($defaultStaff->hasPermission('orders.delete'))->toBeFalse()
        ->and($defaultStaff->hasPermission('products.view'))->toBeFalse();

    $this->actingAs($admin)->post(route('admin.staff.store'), [
        'name' => 'موظف مخصص',
        'email' => 'custom@example.com',
        'password' => 'password123',
        'password_confirmation' => 'password123',
        'role' => User::ROLE_ORDERS,
        'is_active' => '1',
        'permission_mode' => 'custom',
        'permissions' => ['products.edit', 'coupons.view'],
    ])->assertRedirect(route('admin.staff.index'));

    $customStaff = User::where('email', 'custom@example.com')->firstOrFail();
    expect($customStaff->usesCustomPermissions())->toBeTrue()
        ->and($customStaff->effectivePermissions())->toContain('products.edit', 'products.view', 'coupons.view')
        ->and($customStaff->hasPermission('orders.view'))->toBeFalse()
        ->and($customStaff->hasPermission('products.delete'))->toBeFalse();

    expect(ActivityLog::where('subject_type', User::class)->where('action', 'created')->count())->toBe(2);
});

test('admin only permissions cannot be granted to employees', function () {
    $admin = rbacAdmin();

    foreach (['staff.edit', 'roles.view'] as $restricted) {
        $this->actingAs($admin)->post(route('admin.staff.store'), [
            'name' => 'موظف',
            'email' => 'bad-' . str_replace('.', '-', $restricted) . '@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'role' => User::ROLE_ORDERS,
            'is_active' => '1',
            'permission_mode' => 'custom',
            'permissions' => [$restricted],
        ])->assertSessionHasErrors('permissions.0');
    }

    expect(User::where('email', 'like', 'bad-%')->exists())->toBeFalse();

    $staff = rbacStaff(User::ROLE_ORDERS, ['staff.manage']);
    expect($staff->hasPermission('staff.edit'))->toBeFalse()
        ->and($staff->hasPermission('roles.view'))->toBeFalse();
    $this->actingAs($staff)->get(route('admin.staff.index'))->assertForbidden();
    $this->actingAs($staff)->get(route('admin.roles.index'))->assertForbidden();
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
        'permission_mode' => 'custom',
        'permissions' => ['products.edit'],
    ])->assertRedirect(route('admin.staff.index'));

    $staff->refresh();
    expect($staff->name)->toBe('اسم محدث')
        ->and($staff->role)->toBe(User::ROLE_INVENTORY)
        ->and($staff->effectivePermissions())->toContain('products.view', 'products.edit');

    $this->actingAs($admin)->patch(route('admin.staff.toggle', $staff))->assertRedirect();
    expect($staff->fresh()->is_active)->toBeFalse();

    $this->actingAs($admin)->delete(route('admin.staff.destroy', $staff))->assertRedirect(route('admin.staff.index'));
    expect(User::find($staff->id))->toBeNull();
});

test('admin can manage roles and role changes flow to employees using role defaults', function () {
    $admin = rbacAdmin();

    $this->actingAs($admin)->post(route('admin.roles.store'), [
        'key' => 'sales_manager',
        'label' => 'مدير مبيعات',
        'description' => 'إدارة الطلبات والمنتجات معاً.',
        'permissions' => ['orders.view', 'orders.update_status', 'products.view'],
    ])->assertRedirect(route('admin.roles.index'));

    $role = Role::where('key', 'sales_manager')->firstOrFail();

    expect($role->permissions)->toContain('orders.view', 'orders.update_status', 'products.view')
        ->and($role->isEditable())->toBeTrue();

    $this->actingAs($admin)->post(route('admin.staff.store'), [
        'name' => 'مدير المبيعات',
        'email' => 'sales@example.com',
        'password' => 'password123',
        'password_confirmation' => 'password123',
        'role' => 'sales_manager',
        'is_active' => '1',
    ])->assertRedirect(route('admin.staff.index'));

    $roleStaff = User::where('email', 'sales@example.com')->firstOrFail();

    expect($roleStaff->permissions)->toBeNull()
        ->and($roleStaff->role_label)->toBe('مدير مبيعات')
        ->and($roleStaff->hasPermission('orders.update_status'))->toBeTrue()
        ->and($roleStaff->hasPermission('orders.delete'))->toBeFalse();

    $this->actingAs($roleStaff)->get(route('admin.orders.index'))->assertOk();
    $this->actingAs($roleStaff)->get(route('admin.products.index'))->assertOk();
    $this->actingAs($roleStaff)->get(route('admin.products.create'))->assertForbidden();

    // موظف بصلاحيات مخصصة على نفس الدور لا يتأثر بتعديل الدور.
    $customStaff = rbacStaff('sales_manager', ['products.view']);

    // تعديل صلاحيات الدور ينعكس فوراً على أصحاب الصلاحيات الافتراضية.
    $this->actingAs($admin)->put(route('admin.roles.update', $role), [
        'label' => 'مدير المبيعات',
        'description' => 'متابعة الكوبونات.',
        'permissions' => ['coupons.view', 'coupons.edit'],
    ])->assertRedirect(route('admin.roles.index'));

    $role->refresh();
    $roleStaff->refresh();

    expect($role->permissions)->toContain('coupons.view', 'coupons.edit')
        ->and($roleStaff->hasPermission('coupons.edit'))->toBeTrue()
        ->and($roleStaff->hasPermission('orders.view'))->toBeFalse();

    $this->actingAs($roleStaff)->get(route('admin.coupons.index'))->assertOk();
    $this->actingAs($roleStaff)->get(route('admin.orders.index'))->assertForbidden();

    expect($customStaff->fresh()->hasPermission('products.view'))->toBeTrue()
        ->and($customStaff->fresh()->hasPermission('coupons.view'))->toBeFalse();

    // لا يمكن حذف دور مسند لموظفين.
    $this->actingAs($admin)->delete(route('admin.roles.destroy', $role))
        ->assertSessionHas('error');
    expect(Role::find($role->id))->not->toBeNull();

    expect(ActivityLog::where('subject_type', Role::class)->where('action', 'created')->count())->toBe(1)
        ->and(ActivityLog::where('subject_type', Role::class)->where('action', 'updated')->count())->toBe(1);
});

test('default roles can be edited and role labels reflect changes', function () {
    $admin = rbacAdmin();
    $role = Role::findForKey(User::ROLE_ORDERS);
    $staff = rbacStaff(User::ROLE_ORDERS);

    $this->actingAs($admin)->put(route('admin.roles.update', $role), [
        'label' => 'موظف الطلبات والشحن',
        'description' => 'وصف محدث.',
        'permissions' => ['orders.view'],
    ])->assertRedirect(route('admin.roles.index'));

    expect($role->fresh()->label)->toBe('موظف الطلبات والشحن')
        ->and($staff->fresh()->role_label)->toBe('موظف الطلبات والشحن')
        ->and($staff->fresh()->hasPermission('orders.view'))->toBeTrue()
        ->and($staff->fresh()->hasPermission('orders.update_status'))->toBeFalse();
});

test('role validation rejects admin only permissions and protected admin role cannot be changed', function () {
    $admin = rbacAdmin();
    $role = Role::create([
        'key' => 'content_reviewer',
        'label' => 'مراجع المحتوى',
        'permissions' => ['pages.view'],
        'is_locked' => false,
    ]);

    $this->actingAs($admin)->put(route('admin.roles.update', $role), [
        'label' => 'مراجع المحتوى',
        'permissions' => ['staff.edit'],
    ])->assertSessionHasErrors('permissions.0');

    $this->actingAs($admin)->post(route('admin.roles.store'), [
        'key' => 'new_bad_role',
        'label' => 'دور غير صالح',
        'permissions' => ['roles.view'],
    ])->assertSessionHasErrors('permissions.0');

    $this->actingAs($admin)->post(route('admin.roles.store'), [
        'key' => 'admin',
        'label' => 'مدير مكرر',
    ])->assertSessionHasErrors('key');

    $adminRole = Role::findForKey(User::ROLE_ADMIN);

    $this->actingAs($admin)->get(route('admin.roles.edit', $adminRole))->assertOk()->assertSee('صلاحيات مدير النظام');
    $this->actingAs($admin)->put(route('admin.roles.update', $adminRole), [
        'label' => 'تعطيل المدير',
        'permissions' => ['orders.view'],
    ])->assertSessionHasErrors('role');
    $this->actingAs($admin)->delete(route('admin.roles.destroy', $adminRole))
        ->assertSessionHas('error');

    expect($adminRole->fresh()->label)->toBe('مدير النظام');

    // حذف دور غير مستخدم يعمل بنجاح.
    $this->actingAs($admin)->delete(route('admin.roles.destroy', $role))
        ->assertRedirect(route('admin.roles.index'));
    expect(Role::find($role->id))->toBeNull();
});

test('admin cannot demote, deactivate or delete their own account', function () {
    $admin = rbacAdmin();

    $this->actingAs($admin)->put(route('admin.staff.update', $admin), [
        'name' => $admin->name,
        'email' => $admin->email,
        'role' => User::ROLE_ORDERS,
        'is_active' => '1',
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
