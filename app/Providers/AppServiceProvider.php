<?php

namespace App\Providers;

use App\Models\AcademicDocument;
use App\Models\AcademicTimetable;
use App\Models\FeeInvoice;
use App\Models\HrPayroll;
use App\Models\Permission;
use App\Models\StudentEnrollment;
use App\Models\StudentExamResult;
use App\Models\User;
use App\Policies\AcademicTimetablePolicy;
use App\Policies\DocumentPolicy;
use App\Policies\ExamResultPolicy;
use App\Policies\FeeInvoicePolicy;
use App\Policies\HrPayrollPolicy;
use App\Policies\StudentEnrollmentPolicy;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Gate::before(static function (User $user, string $ability): ?bool {
            if ($user->isSuperAdmin()) {
                return true;
            }

            if (! str_contains($ability, '.')) {
                return null;
            }

            $permissionExists = Permission::query()
                ->where('name', $ability)
                ->where('guard_name', $user->permissionGuardName())
                ->exists();

            return $permissionExists ? $user->hasPermissionTo($ability) : null;
        });

        // Register Authorization Policies
        Gate::policy(StudentExamResult::class, ExamResultPolicy::class);
        Gate::policy(AcademicDocument::class, DocumentPolicy::class);
        Gate::policy(StudentEnrollment::class, StudentEnrollmentPolicy::class);
        Gate::policy(FeeInvoice::class, FeeInvoicePolicy::class);
        Gate::policy(AcademicTimetable::class, AcademicTimetablePolicy::class);
        Gate::policy(HrPayroll::class, HrPayrollPolicy::class);
    }
}
