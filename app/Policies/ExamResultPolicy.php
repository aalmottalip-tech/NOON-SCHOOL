<?php

namespace App\Policies;

use App\Models\StudentExamResult;
use App\Models\User;

class ExamResultPolicy
{
    /**
     * Determine whether the user can view any models.
     */
    public function viewAny(User $user): bool
    {
        return $user->isAdmin() || $user->isTeacher();
    }

    /**
     * Determine whether the user can view the model.
     * Strict rule:
     * - Admin: always allowed.
     * - Teacher: allowed if they teach the exam subject or created the exam.
     * - Student: ONLY if it belongs to their enrollment AND the exam is published.
     * - Guardian: ONLY if it belongs to their child AND the exam is published.
     */
    public function view(User $user, StudentExamResult $result): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        $exam = $result->exam;
        $enrollment = $result->enrollment;

        // Teacher access check
        if ($user->isTeacher()) {
            $employee = $user->employeeProfile;

            return $employee && ($exam->hr_employee_id === $employee->id || $exam->created_by === $user->id);
        }

        // Must be published for students and guardians
        if (! $result->is_published || ! $exam->isPublished()) {
            return false;
        }

        // Student access check
        if ($user->isStudent()) {
            return $enrollment && $enrollment->user_id === $user->id;
        }

        // Guardian access check
        if ($user->isGuardian()) {
            return $enrollment && $user->children()->where('users.id', $enrollment->user_id)->exists();
        }

        return false;
    }

    /**
     * Determine whether the user can update/grade the exam result.
     * Strict rule:
     * - Admin: allowed.
     * - Teacher: allowed ONLY if they are assigned to this exam.
     * - Students and Guardians: NEVER allowed.
     */
    public function update(User $user, StudentExamResult $result): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        if ($user->isTeacher()) {
            $employee = $user->employeeProfile;
            $exam = $result->exam;

            return $employee && ($exam->hr_employee_id === $employee->id || $exam->created_by === $user->id);
        }

        return false;
    }

    /**
     * Determine whether the user can publish the exam result.
     */
    public function publish(User $user, StudentExamResult $result): bool
    {
        return $user->isAdmin() || ($user->isTeacher() && $result->exam->hr_employee_id === $user->employeeProfile?->id);
    }
}
