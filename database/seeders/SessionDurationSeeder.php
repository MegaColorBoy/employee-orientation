<?php

namespace Database\Seeders;

use App\Models\SessionDuration;
use Illuminate\Database\Seeder;

class SessionDurationSeeder extends Seeder
{
    public function run(): void
    {
        $durations = [
            ['title_en' => 'Two hours', 'title_ar' => 'ساعتان', 'duration_minutes' => 120, 'is_custom' => false],
            ['title_en' => 'Two and a half hours', 'title_ar' => 'ساعتان ونصف', 'duration_minutes' => 150, 'is_custom' => false],
            ['title_en' => 'Three hours', 'title_ar' => 'ثلاث ساعات', 'duration_minutes' => 180, 'is_custom' => false],
            ['title_en' => 'Three and a half hours', 'title_ar' => 'ثلاث ساعات ونصف', 'duration_minutes' => 210, 'is_custom' => false],
            ['title_en' => 'Four hours', 'title_ar' => 'أربع ساعات', 'duration_minutes' => 240, 'is_custom' => false],
            ['title_en' => 'Full day', 'title_ar' => 'يوم كامل', 'duration_minutes' => null, 'is_custom' => false],
            ['title_en' => 'Other', 'title_ar' => 'أخرى', 'duration_minutes' => null, 'is_custom' => true],
        ];

        foreach ($durations as $sortOrder => $duration) {
            $sessionDuration = SessionDuration::withTrashed()->updateOrCreate(
                ['title_en' => $duration['title_en']],
                [...$duration, 'is_active' => true, 'sort_order' => $sortOrder],
            );

            $sessionDuration->restore();
        }
    }
}
