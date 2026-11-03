<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * Class HrEmployee
 *
 * @property int $id
 * @property int|null $user_id
 * @property string $employee_number
 * @property string $first_name
 * @property string $last_name
 * @property string $position
 * @property int|null $department_id
 * @property Carbon $hire_date
 * @property float $base_salary
 * @property string|null $phone
 * @property string|null $address
 * @property string $status (active, on_leave, terminated, suspended)
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read string $full_name
 * @property-read User|null $user
 * @property-read HrDepartment|null $department
 * @property-read Collection<int, AcademicSubject> $subjects
 * @property-read Collection<int, HrPayroll> $payrolls
 * @property-read Collection<int, HrBonus> $bonuses
 * @property-read Collection<int, HrDeducation> $deductions
 * @property-read Collection<int, HrAttendance> $attendances
 * @property-read Collection<int, HrTeacherAvailability> $availabilities
 * @property-read Collection<int, AcademicTimetableSlot> $timetableSlots
 * @property-read Collection<int, AcademicExam> $exams
 */
class HrEmployee extends Model
{
    use HasFactory;

    protected $table = 'hr_employees';

    protected $fillable = [
        'user_id',
        'employee_number',
        'first_name',
        'last_name',
        'position',
        'department_id',
        'hire_date',
        'base_salary',
        'phone',
        'address',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'hire_date' => 'date',
            'base_salary' => 'decimal:2',
        ];
    }

    /**
     * Get the employee's full name.
     *
     * @return Attribute<string, never>
     */
    protected function fullName(): Attribute
    {
        return Attribute::make(
            get: fn () => "{$this->first_name} {$this->last_name}",
        );
    }

    /**
     * User account linked to this staff/teacher.
     *
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * Department this employee belongs to.
     *
     * @return BelongsTo<HrDepartment, $this>
     */
    public function department(): BelongsTo
    {
        return $this->belongsTo(HrDepartment::class, 'department_id');
    }

    /**
     * Subjects this employee (teacher) is qualified to teach.
     *
     * @return BelongsToMany<AcademicSubject, $this>
     */
    public function subjects(): BelongsToMany
    {
        return $this->belongsToMany(AcademicSubject::class, 'academic_teacher_subject', 'hr_employee_id', 'academic_subject_id')
            ->withTimestamps();
    }

    /**
     * Payroll records for this employee.
     *
     * @return HasMany<HrPayroll, $this>
     */
    public function payrolls(): HasMany
    {
        return $this->hasMany(HrPayroll::class, 'hr_employee_id');
    }

    /**
     * Bonuses awarded to this employee.
     *
     * @return HasMany<HrBonus, $this>
     */
    public function bonuses(): HasMany
    {
        return $this->hasMany(HrBonus::class, 'hr_employee_id');
    }

    /**
     * Deductions applied to this employee.
     *
     * @return HasMany<HrDeducation, $this>
     */
    public function deductions(): HasMany
    {
        return $this->hasMany(HrDeducation::class, 'hr_employee_id');
    }

    /**
     * Attendance records for this employee.
     *
     * @return HasMany<HrAttendance, $this>
     */
    public function attendances(): HasMany
    {
        return $this->hasMany(HrAttendance::class, 'hr_employee_id');
    }

    /**
     * Teacher availability slots / blackout periods.
     *
     * @return HasMany<HrTeacherAvailability, $this>
     */
    public function availabilities(): HasMany
    {
        return $this->hasMany(HrTeacherAvailability::class, 'hr_employee_id');
    }

    /**
     * Timetable slots assigned to this teacher.
     *
     * @return HasMany<AcademicTimetableSlot, $this>
     */
    public function timetableSlots(): HasMany
    {
        return $this->hasMany(AcademicTimetableSlot::class, 'hr_employee_id');
    }

    /**
     * Exams created by or assigned to this teacher.
     *
     * @return HasMany<AcademicExam, $this>
     */
    public function exams(): HasMany
    {
        return $this->hasMany(AcademicExam::class, 'hr_employee_id');
    }
}
