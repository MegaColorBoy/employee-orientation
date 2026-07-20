<?php

test('the application is available', function () {
    $this->get('/')->assertOk();
});

test('the Filament login is available', function () {
    $this->get('/admin/login')->assertOk();
});

test('public registration is disabled', function () {
    $this->get('/register')->assertNotFound();
});
