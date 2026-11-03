<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Models\AcademicSubject;
use App\Models\HrEmployee;
use App\Models\StudentAttendance;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Teacher Dashboard Controller
 *
 * Provides the teacher's personal dashboard with class and subject information.
 */
class TeacherDashboardController extends Controller
{
    /**
     * Display the teacher dashboard.
     */
    public function index(Request $request): View
    {
        $user = $request->user();
        $employee = HrEmployee::with('department')->where('user_id', $user->id)->first();

        $stats = [];

        if ($employee) {
            $subjects = AcademicSubject::whereHas('teachers', fn ($q) => $q->where('hr_employees.id', $employee->id))->get();
            $stats = [
                'assigned_subjects' => $subjects->count(),
                'subjects' => $subjects,
                'employee' => $employee,
                'today_absences' => StudentAttendance::where('recorded_by', $user->id)
                    ->whereDate('date', today())
                    ->where('status', 'absent')
                    ->count(),
            ];
        }

        return view('dashboard.teacher.index', compact('stats', 'employee'));
    }
}
