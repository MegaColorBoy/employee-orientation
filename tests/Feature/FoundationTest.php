<?php

test('the application is available', function () {
    $this->get('/')
        ->assertOk()
        ->assertSee('/images/moca-logo.png', false);
});

test('non-admin authentication pages use locally hosted SweetAlert assets', function () {
    $this->get('/login')
        ->assertOk()
        ->assertSee('/vendor/sweetalert2/11.26.25/sweetalert2.min.css', false)
        ->assertSee('/vendor/sweetalert2/11.26.25/sweetalert2.all.min.js', false);

    $this->get('/forgot-password')
        ->assertOk()
        ->assertSee('/vendor/sweetalert2/11.26.25/sweetalert2.min.css', false)
        ->assertSee('/vendor/sweetalert2/11.26.25/sweetalert2.all.min.js', false);
});

test('the Filament login is available', function () {
    $this->get('/admin/login')
        ->assertOk()
        ->assertSee('/images/moca-logo.png', false);
});

test('public registration is disabled', function () {
    $this->get('/register')->assertNotFound();
});
