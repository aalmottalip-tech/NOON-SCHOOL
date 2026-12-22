<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Models\AcademicGrade;
use App\Models\AcademicSection;
use App\Models\FeeInvoice;
use App\Models\HrEmployee;
use App\Models\StudentEnrollment;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\View\View;

/**
 * Admin Dashboard Controller
 *
 * Provides the main admin dashboard with system-wide statistics.
 */
class AdminDashboardController extends Controller
{
    /**
     * Display the admin dashboard.
     */
    public function index(): View
    {
        $stats = [
            'total_students' => User::whereHas('roles', fn (Builder $query) => $query->where('roles.name', 'Student')->where('roles.guard_name', 'web'))->count(),
            'total_teachers' => User::whereHas('roles', fn (Builder $query) => $query->where('roles.name', 'Teacher')->where('roles.guard_name', 'web'))->count(),
            'total_guardians' => User::whereHas('roles', fn (Builder $query) => $query->where('roles.name', 'Guardian')->where('roles.guard_name', 'web'))->count(),
            'total_employees' => HrEmployee::where('status', 'active')->count(),
            'total_grades' => AcademicGrade::where('is_active', true)->count(),
            'total_sections' => AcademicSection::where('is_active', true)->count(),
            'total_enrollments' => StudentEnrollment::where('status', 'active')->count(),
            'unpaid_invoices' => FeeInvoice::where('status', 'unpaid')->count(),
            'partial_invoices' => FeeInvoice::where('status', 'partial')->count(),
            'total_collected' => FeeInvoice::sum('paid_amount'),
            'total_pending' => FeeInvoice::whereIn('status', ['unpaid', 'partial'])
                ->selectRaw('SUM(total_amount - paid_amount) as pending')
                ->value('pending') ?? 0,
        ];

        return view('dashboard.admin.index', compact('stats'));
    }
}
