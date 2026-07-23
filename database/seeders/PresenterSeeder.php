<?php

namespace Database\Seeders;

use App\Models\Presenter;
use Illuminate\Database\Seeder;

class PresenterSeeder extends Seeder
{
    public function run(): void
    {
        $presenters = [
            ['employee_id' => 'PRES-001', 'name_en' => 'Orientation Presenter 1', 'name_ar' => 'مقدم جلسة التعريف 1'],
            ['employee_id' => 'PRES-002', 'name_en' => 'Orientation Presenter 2', 'name_ar' => 'مقدم جلسة التعريف 2'],
            ['employee_id' => 'PRES-003', 'name_en' => 'Orientation Presenter 3', 'name_ar' => 'مقدم جلسة التعريف 3'],
            ['employee_id' => 'PRES-004', 'name_en' => 'Orientation Presenter 4', 'name_ar' => 'مقدم جلسة التعريف 4'],
            ['employee_id' => 'PRES-005', 'name_en' => 'Orientation Presenter 5', 'name_ar' => 'مقدم جلسة التعريف 5'],
        ];

        foreach ($presenters as $presenter) {
            Presenter::withTrashed()->firstOrCreate(
                ['employee_id' => $presenter['employee_id']],
                [...$presenter, 'email' => null, 'is_active' => true],
            );
        }
    }
}
