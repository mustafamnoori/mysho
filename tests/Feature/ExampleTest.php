<?php

it('returns a successful response', function () {
    $response = $this->get('/');

    $response->assertRedirect(route('products.index', absolute: false));
});

test('login modal is hidden for guests on the products page', function () {
    $response = $this->get(route('products.index'));

    $response->assertOk();
    $response->assertSee('data-auth-modal', false);
    $response->assertSee('hidden', false);
});
