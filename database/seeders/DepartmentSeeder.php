<?php

namespace Database\Seeders;

use App\Models\Department;
use Illuminate\Database\Seeder;

class DepartmentSeeder extends Seeder
{
    public function run(): void
    {
        $departments = [
            ['title_en' => 'Digital Transformation Department', 'title_ar' => 'إدارة التحول الرقمي'],
            ['title_en' => 'Financial Services Department', 'title_ar' => 'إدارة الخدمات المالية'],
            ['title_en' => 'Administrative Affairs Department', 'title_ar' => 'إدارة الشؤون الإدارية'],
            ['title_en' => 'Contracts and Procurement Department', 'title_ar' => 'إدارة العقود والمشتريات'],
            ['title_en' => 'Government Relations and Protocol Department', 'title_ar' => 'إدارة العلاقات الحكومية والمراسم'],
            ['title_en' => 'Events and Creative Content Department - Media Team', 'title_ar' => 'إدارة الفعاليات والمحتوى الإبداعي - فريق الإعلام'],
            ['title_en' => 'Events and Creative Content Department - Marketing and Creative Content Team', 'title_ar' => 'إدارة الفعاليات والمحتوى الإبداعي - فريق التسويق والمحتوى الإبداعي'],
            ['title_en' => 'Events and Creative Content Department - Events Team', 'title_ar' => 'إدارة الفعاليات والمحتوى الإبداعي - فريق الفعاليات'],
            ['title_en' => 'Human Resources Services Department', 'title_ar' => 'إدارة خدمات الموارد البشرية'],
            ['title_en' => 'Human Resources Services Department - Integrated Experience Center', 'title_ar' => 'إدارة خدمات الموارد البشرية - مركز التجربة المتكاملة'],
            ['title_en' => 'Results Management Office', 'title_ar' => 'مكتب إدارة النتائج'],
            ['title_en' => 'Cybersecurity Office', 'title_ar' => 'مكتب الأمن السيبراني'],
            ['title_en' => 'Project Management Team', 'title_ar' => 'فريق إدارة المشاريع'],
        ];

        foreach ($departments as $department) {
            $model = Department::withTrashed()->updateOrCreate(
                ['title_ar' => $department['title_ar']],
                [...$department, 'is_active' => true],
            );

            $model->restore();
        }
    }
}
