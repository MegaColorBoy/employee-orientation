<?php

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

uses(DatabaseMigrations::class);

test('the open programme invariant migration fails before ddl when duplicate legacy rows exist', function () {
    Schema::table('orientation_programmes', function (Blueprint $table): void {
        $table->dropUnique('orientation_programmes_one_open_unique');
        $table->dropColumn('open_slot');
    });
    $now = now();
    DB::table('orientation_programmes')->insert([
        [
            'title_en' => 'First legacy open programme',
            'title_ar' => 'البرنامج الأول',
            'status' => 'open',
            'created_at' => $now,
            'updated_at' => $now,
        ],
        [
            'title_en' => 'Second legacy open programme',
            'title_ar' => 'البرنامج الثاني',
            'status' => 'open',
            'created_at' => $now,
            'updated_at' => $now,
        ],
    ]);
    $migration = require database_path('migrations/2026_07_21_140000_enforce_one_open_orientation_programme.php');

    expect(fn () => $migration->up())
        ->toThrow(RuntimeException::class, 'Resolve duplicate open orientation programmes')
        ->and(Schema::hasColumn('orientation_programmes', 'open_slot'))->toBeFalse();

    DB::table('orientation_programmes')->where('title_en', 'Second legacy open programme')->delete();
    $migration->up();

    expect(Schema::hasColumn('orientation_programmes', 'open_slot'))->toBeTrue();
});
