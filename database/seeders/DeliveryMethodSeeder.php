<?php

namespace Database\Seeders;

use App\Models\DeliveryMethod;
use Illuminate\Database\Seeder;

class DeliveryMethodSeeder extends Seeder
{
    public function run(): void
    {
        $methods = [
            ['title_en' => 'In person', 'title_ar' => 'حضورياً'],
            ['title_en' => 'Presentation', 'title_ar' => 'عرض تقديمي'],
            ['title_en' => 'Field visit', 'title_ar' => 'زيارة ميدانية'],
        ];

        foreach ($methods as $sortOrder => $method) {
            $deliveryMethod = DeliveryMethod::withTrashed()->updateOrCreate(
                ['title_en' => $method['title_en']],
                [...$method, 'is_active' => true, 'sort_order' => $sortOrder],
            );

            $deliveryMethod->restore();
        }
    }
}
