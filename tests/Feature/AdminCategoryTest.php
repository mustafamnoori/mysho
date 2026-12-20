<?php

use App\Models\Category;
use App\Models\Product;
use App\Models\User;

test('admin can create a main category and a subcategory with image', function () {
    $admin = User::factory()->create();
    $admin->forceFill(['role' => 'admin'])->save();

    $main = Category::create([
        'name' => 'ملابس',
        'slug' => 'ملابس',
    ]);

    $response = $this->actingAs($admin)->post(route('admin.categories.store'), [
        'name' => 'ملابس رجالية',
        'parent_id' => $main->id,
    ]);

    $response->assertRedirect(route('admin.categories.index'));
    $response->assertSessionHas('success');

    $this->assertDatabaseHas('categories', [
        'name' => 'ملابس رجالية',
        'parent_id' => $main->id,
    ]);
});

test('category cannot be assigned inside itself', function () {
    $admin = User::factory()->create();
    $admin->forceFill(['role' => 'admin'])->save();

    $category = Category::create([
        'name' => 'إلكترونيات',
        'slug' => 'إلكترونيات',
    ]);

    $response = $this->actingAs($admin)->put(route('admin.categories.update', $category), [
        'name' => 'إلكترونيات',
        'parent_id' => $category->id,
    ]);

    $response->assertSessionHasErrors('parent_id');
});

test('main category filter includes products from subcategories', function () {
    $main = Category::create([
        'name' => 'قسم رئيسي',
        'slug' => 'main-filter-test',
    ]);

    $child = Category::create([
        'name' => 'قسم فرعي',
        'slug' => 'sub-filter-test',
        'parent_id' => $main->id,
    ]);

    $product = Product::create([
        'name' => 'منتج فرعي',
        'slug' => 'sub-product-test',
        'price' => 100,
        'stock' => 5,
        'category_id' => $child->id,
    ]);

    $response = $this->get(route('products.index', ['category' => $main->id]));

    $response->assertOk();
    $response->assertSee($product->name);
    $response->assertSee($child->name);
});
