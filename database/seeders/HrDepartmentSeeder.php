<?php

namespace Database\Seeders;

use App\Models\HrDepartment;
use Illuminate\Database\Seeder;

class HrDepartmentSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $departments = [
            [
                'name' => 'قسم العلوم والرياضيات',
                'code' => 'SCI-MATH',
                'description' => 'قسم معني بتدريس الرياضيات والفيزياء والكيمياء والأحياء.',
                'is_active' => true,
            ],
            [
                'name' => 'قسم اللغات والعلوم الإنسانية',
                'code' => 'LANG-HUM',
                'description' => 'قسم معني باللغة العربية والإنجليزية والتربية الإسلامية والدراسات الاجتماعية.',
                'is_active' => true,
            ],
            [
                'name' => 'قسم الشؤون المالية والمحاسبة',
                'code' => 'FINANCE',
                'description' => 'إدارة الرسوم الدراسية، والتحصيلات، ورواتب المعلمين والموظفين.',
                'is_active' => true,
            ],
            [
                'name' => 'قسم الإدارة العامة وشؤون الطلاب',
                'code' => 'ADMIN-SA',
                'description' => 'إدارة التسجيل والقبول، ومتابعة الانضباط وشؤون أولياء الأمور.',
                'is_active' => true,
            ],
        ];

        foreach ($departments as $dept) {
            HrDepartment::firstOrCreate(['code' => $dept['code']], $dept);
        }
    }
}
