<?php

namespace App\Policies;

use App\Models\StudentEnrollment;
use App\Models\User;

class StudentEnrollmentPolicy
{
    /**
     * Determine whether the user can view the student enrollment.
     */
    public function view(User $user, StudentEnrollment $enrollment): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        // Student viewing their own record
        if ($user->isStudent() && $enrollment->user_id === $user->id) {
            return true;
        }

        // Guardian viewing their child's record
        if ($user->isGuardian()) {
            return $user->children()->where('users.id', $enrollment->user_id)->exists();
        }

        // Teacher teaching this student's section
        if ($user->isTeacher()) {
            $employee = $user->employeeProfile;
            if (! $employee) {
                return false;
            }

            return $enrollment->section->subjects()
                ->wherePivot('hr_employee_id', $employee->id)
                ->exists();
        }

        return false;
    }

    /**
     * Determine whether the user can create an enrollment.
     */
    public function create(User $user): bool
    {
        return $user->isAdmin();
    }

    /**
     * Determine whether the user can update the enrollment.
     */
    public function update(User $user, StudentEnrollment $enrollment): bool
    {
        return $user->isAdmin();
    }
}
