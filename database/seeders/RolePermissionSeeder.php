<?php

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\Role;
use Illuminate\Database\Seeder;

class RolePermissionSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Core permissions
        $permissions = [
            // Academic Structure
            'academic.view',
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
            'promotion.request',

            // Documents
            'documents.view',
            'documents.upload',
            'documents.verify',

            // Announcements & Notifications
            'announcements.view',
            'announcements.publish',
            'security.view',
            'security.users.manage',
            'security.permissions.manage',
            'audit.view',
        ];

        $webPermissionRecords = collect($permissions)
            ->map(static fn (string $permission): Permission => Permission::firstOrCreate([
                'name' => $permission,
                'guard_name' => 'web',
            ]));
        $adminPermissionRecords = collect($permissions)
            ->map(static fn (string $permission): Permission => Permission::firstOrCreate([
                'name' => $permission,
                'guard_name' => 'admin',
            ]));

        // Roles
        $adminRole = Role::firstOrCreate(['name' => 'Admin', 'guard_name' => 'admin']);
        $teacherRole = Role::firstOrCreate(['name' => 'Teacher', 'guard_name' => 'web']);
        $studentRole = Role::firstOrCreate(['name' => 'Student', 'guard_name' => 'web']);
        $guardianRole = Role::firstOrCreate(['name' => 'Guardian', 'guard_name' => 'web']);

        $adminPermissionIds = $adminRole->wasRecentlyCreated
            ? $adminPermissionRecords->pluck('id')->all()
            : $adminPermissionRecords->filter(static fn (Permission $permission): bool => $permission->wasRecentlyCreated)
                ->pluck('id')
                ->all();
        $adminRole->permissions()->syncWithoutDetaching(array_fill_keys($adminPermissionIds, ['type' => 'allow']));

        if ($teacherRole->wasRecentlyCreated) {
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
        }

        if ($studentRole->wasRecentlyCreated) {
            $studentRole->syncPermissions([
                'timetable.view',
                'exams.view',
                'documents.view',
                'announcements.view',
                'promotion.request',
            ]);
        }

        $studentTransferPermission = $webPermissionRecords->firstWhere('name', 'promotion.request');
        if ($studentTransferPermission?->wasRecentlyCreated) {
            $studentRole->permissions()->syncWithoutDetaching([
                $studentTransferPermission->id => ['type' => 'allow'],
            ]);
            $guardianRole->permissions()->syncWithoutDetaching([
                $studentTransferPermission->id => ['type' => 'allow'],
            ]);
        }

        if ($guardianRole->wasRecentlyCreated) {
            $guardianRole->syncPermissions([
                'timetable.view',
                'exams.view',
                'finance.invoices.view',
                'documents.view',
                'announcements.view',
                'promotion.request',
            ]);
        }
    }
}
