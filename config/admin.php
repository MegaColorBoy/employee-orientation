<?php

$path = trim((string) env('ADMIN_PANEL_PATH', '/admin'), '/');

if (! preg_match('#^[A-Za-z0-9_-]+(?:/[A-Za-z0-9_-]+)*$#', $path)) {
    $path = 'admin';
}

return [
    'path' => $path !== '' ? $path : 'admin',
];
