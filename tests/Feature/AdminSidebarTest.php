<?php

use App\Models\User;

test('admin sidebar navigation is wired as a dedicated scrollable container', function () {
    $admin = User::factory()->create();
    $admin->forceFill(['role' => 'admin'])->save();

    $this->actingAs($admin)
        ->get(route('admin.dashboard'))
        ->assertOk()
        ->assertSee('data-admin-sidebar-nav', false)
        ->assertSee('admin-sidebar-scroll', false)
        ->assertSee('overscroll-contain', false)
        ->assertSee('flex-1 min-h-0 overflow-y-auto', false);
});
