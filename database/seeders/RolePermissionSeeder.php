<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RolePermissionSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Reset cached roles and permissions
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        // Core permissions
        $permissions = [
            // Academic Structure
            'academic.view',
            'academic.manage',
            'grades.manage',
            'sections.manage',
            'subjects.manage',
            'enrollments.manage',

            // HR & Payroll
            'hr.employees.view',
            'hr.employees.manage',
            'hr.payroll.view',
            'hr.payroll.manage',
            'hr.attendance.view',
            'hr.attendance.manage',

            // Finance
            'finance.invoices.view',
            'finance.invoices.manage',
            'finance.payments.manage',
            'finance.reports.view',

            // Attendance
            'attendance.students.view',
            'attendance.students.record',

            // Timetable
            'timetable.view',
            'timetable.manage',
            'timetable.propose_change',

            // Grading & Exams
            'exams.view',
            'exams.manage',
            'exams.grade',
            'exams.publish',

            // Promotion & Transfer
            'promotion.manage',

            // Documents
            'documents.view',
            'documents.upload',
            'documents.verify',

            // Announcements & Notifications
            'announcements.view',
            'announcements.publish',
            'audit.view',
        ];

        foreach ($permissions as $permission) {
            Permission::firstOrCreate(['name' => $permission, 'guard_name' => 'web']);
        }

        // Roles
        $adminRole = Role::firstOrCreate(['name' => 'Admin', 'guard_name' => 'web']);
        $teacherRole = Role::firstOrCreate(['name' => 'Teacher', 'guard_name' => 'web']);
        $studentRole = Role::firstOrCreate(['name' => 'Student', 'guard_name' => 'web']);
        $guardianRole = Role::firstOrCreate(['name' => 'Guardian', 'guard_name' => 'web']);

        // Admin gets all permissions
        $adminRole->syncPermissions(Permission::all());

        // Teacher permissions
        $teacherRole->syncPermissions([
            'academic.view',
            'attendance.students.record',
            'attendance.students.view',
            'timetable.view',
            'timetable.propose_change',
            'exams.view',
            'exams.manage',
            'exams.grade',
            'documents.view',
            'documents.upload',
            'announcements.view',
        ]);

        // Student permissions
        $studentRole->syncPermissions([
            'timetable.view',
            'exams.view',
            'documents.view',
            'announcements.view',
        ]);

        // Guardian permissions
        $guardianRole->syncPermissions([
            'timetable.view',
            'exams.view',
            'finance.invoices.view',
            'documents.view',
            'announcements.view',
        ]);
    }
}
