<?php

namespace Database\Seeders;

use App\Models\HrAttendance;
use App\Models\HrBonus;
use App\Models\HrDeducation;
use App\Models\HrDepartment;
use App\Models\HrEmployee;
use App\Models\HrPayroll;
use App\Models\HrTeacherAvailability;
use App\Models\User;
use Illuminate\Database\Seeder;

class HrEmployeeSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $sciDept = HrDepartment::where('code', 'SCI-MATH')->first();
        $langDept = HrDepartment::where('code', 'LANG-HUM')->first();
        $adminUser = User::where('email', 'admin@noon.test')->first();

        $employees = [
            [
                'email' => 'teacher.math@noon.test',
                'employee_number' => 'EMP-1001',
                'first_name' => 'خليل',
                'last_name' => 'إبراهيم',
                'position' => 'معلم رياضيات أول',
                'department_id' => $sciDept?->id,
                'hire_date' => '2023-08-15',
                'base_salary' => 7500.00,
                'phone' => '0502223344',
                'address' => 'الرياض - حي النخيل',
                'status' => 'active',
            ],
            [
                'email' => 'teacher.science@noon.test',
                'employee_number' => 'EMP-1002',
                'first_name' => 'منى',
                'last_name' => 'الصالح',
                'position' => 'معلمة فيزياء وعلوم',
                'department_id' => $sciDept?->id,
                'hire_date' => '2023-09-01',
                'base_salary' => 7200.00,
                'phone' => '0503334455',
                'address' => 'الرياض - حي الياسمين',
                'status' => 'active',
            ],
            [
                'email' => 'teacher.arabic@noon.test',
                'employee_number' => 'EMP-1003',
                'first_name' => 'فهد',
                'last_name' => 'الكردي',
                'position' => 'معلم لغة عربية',
                'department_id' => $langDept?->id,
                'hire_date' => '2022-08-20',
                'base_salary' => 7000.00,
                'phone' => '0504445566',
                'address' => 'الرياض - حي الملقا',
                'status' => 'active',
            ],
            [
                'email' => 'teacher.english@noon.test',
                'employee_number' => 'EMP-1004',
                'first_name' => 'سارة',
                'last_name' => 'العلي',
                'position' => 'معلمة لغة إنجليزية',
                'department_id' => $langDept?->id,
                'hire_date' => '2024-01-10',
                'base_salary' => 7300.00,
                'phone' => '0505556677',
                'address' => 'الرياض - حي الصحافة',
                'status' => 'active',
            ],
        ];

        foreach ($employees as $data) {
            $user = User::where('email', $data['email'])->first();

            $employee = HrEmployee::firstOrCreate(
                ['employee_number' => $data['employee_number']],
                [
                    'user_id' => $user?->id,
                    'first_name' => $data['first_name'],
                    'last_name' => $data['last_name'],
                    'position' => $data['position'],
                    'department_id' => $data['department_id'],
                    'hire_date' => $data['hire_date'],
                    'base_salary' => $data['base_salary'],
                    'phone' => $data['phone'],
                    'address' => $data['address'],
                    'status' => $data['status'],
                ]
            );

            // Add sample bonus
            HrBonus::firstOrCreate(
                [
                    'hr_employee_id' => $employee->id,
                    'reason' => 'مكافأة تميز وإشراف على الأنشطة المدرسية',
                ],
                [
                    'amount' => 500.00,
                    'date' => now()->subDays(10)->toDateString(),
                    'created_by' => $adminUser?->id,
                ]
            );

            // Add sample deduction
            HrDeducation::firstOrCreate(
                [
                    'hr_employee_id' => $employee->id,
                    'reason' => 'تأخير غير مبرر في تسليم الدرجات',
                ],
                [
                    'amount' => 150.00,
                    'date' => now()->subDays(5)->toDateString(),
                    'created_by' => $adminUser?->id,
                ]
            );

            // Add sample payroll record
            $totals = HrPayroll::totalsFor($employee, 2026, 10);
            HrPayroll::firstOrCreate(
                [
                    'hr_employee_id' => $employee->id,
                    'year' => 2026,
                    'month' => 10,
                ],
                [
                    'base_salary' => $totals['base_salary'],
                    'total_bonuses' => $totals['total_bonuses'],
                    'total_deductions' => $totals['total_deductions'],
                    'net_salary' => $totals['net_salary'],
                    'status' => 'paid',
                    'processed_by' => $adminUser?->id,
                    'paid_at' => now()->subDays(3),
                ]
            );

            // Add recent attendance
            for ($i = 0; $i < 5; $i++) {
                $date = now()->subDays($i)->toDateString();
                HrAttendance::firstOrCreate(
                    [
                        'hr_employee_id' => $employee->id,
                        'date' => $date,
                    ],
                    [
                        'check_in_time' => '07:25:00',
                        'check_out_time' => '14:10:00',
                        'status' => 'present',
                        'notes' => 'حضور في الموعد المحدد',
                    ]
                );
            }

            // Teacher availability: Add a blackout period for each teacher (e.g. Thursday period 6)
            HrTeacherAvailability::firstOrCreate(
                [
                    'hr_employee_id' => $employee->id,
                    'day_of_week' => 'thursday',
                    'period_number' => 6,
                ],
                [
                    'reason' => 'اجتماع تنسيق قسم المادة الأسبوعي',
                ]
            );
        }
    }
}
