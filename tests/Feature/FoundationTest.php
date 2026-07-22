<?php

test('the application is available', function () {
    $this->get('/')
        ->assertOk()
        ->assertSee('/images/moca-logo.png', false);
});

test('the Filament login is available', function () {
    $this->get('/admin/login')
        ->assertOk()
        ->assertSee('/images/moca-logo.png', false);
});

test('public registration is disabled', function () {
    $this->get('/register')->assertNotFound();
});
