<?php

namespace App\Policies;

use App\Models\AcademicTimetable;
use App\Models\User;

class AcademicTimetablePolicy
{
    /**
     * Determine whether the user can view the timetable.
     */
    public function view(User $user, AcademicTimetable $timetable): bool
    {
        if ($user->isAdmin() || $user->isTeacher()) {
            return true;
        }

        // Draft timetables can only be viewed by Admin or Teachers
        if ($timetable->status === 'draft') {
            return false;
        }

        // Student in this section
        if ($user->isStudent()) {
            return $user->activeEnrollment?->academic_section_id === $timetable->academic_section_id;
        }

        // Guardian with child in this section
        if ($user->isGuardian()) {
            return $user->children()
                ->whereHas('studentEnrollments', function ($query) use ($timetable) {
                    $query->where('academic_section_id', $timetable->academic_section_id)
                        ->where('status', 'active');
                })
                ->exists();
        }

        return false;
    }

    /**
     * Determine whether the user can manage/modify official timetables.
     */
    public function manage(User $user): bool
    {
        return $user->isAdmin();
    }
}
