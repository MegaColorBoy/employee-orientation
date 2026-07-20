<?php

use App\Models\Department;

test('localized titles use the requested language', function () {
    $department = new Department([
        'title_en' => 'Finance',
        'title_ar' => 'المالية',
    ]);

    expect($department->localizedTitle('en'))->toBe('Finance')
        ->and($department->localizedTitle('ar'))->toBe('المالية');
});

test('localized titles fall back to the alternate language', function () {
    $department = new Department([
        'title_en' => 'Finance',
        'title_ar' => '',
    ]);

    expect($department->localizedTitle('ar'))->toBe('Finance');
});
