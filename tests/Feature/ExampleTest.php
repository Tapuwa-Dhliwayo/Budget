<?php

test('home redirects into the nativephp dashboard shell', function () {
    $response = $this->get(route('home'));

    $response->assertRedirect(route('dashboard'));
});
