<?php

namespace App\Policies;

use App\Models\HrPayroll;
use App\Models\User;

class HrPayrollPolicy
{
    /**
     * Determine whether the user can view any payrolls.
     */
    public function viewAny(User $user): bool
    {
        return $user->isAdmin();
    }

    /**
     * Determine whether the user can view a specific payroll record.
     */
    public function view(User $user, HrPayroll $payroll): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        // Employee viewing their own payroll
        return $user->employeeProfile && $user->employeeProfile->id === $payroll->hr_employee_id;
    }

    /**
     * Determine whether the user can manage or process payrolls.
     */
    public function manage(User $user): bool
    {
        return $user->isAdmin();
    }
}
