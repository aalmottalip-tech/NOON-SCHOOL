<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * Class AcademicSection
 *
 * @property int $id
 * @property int $academic_grade_id
 * @property string $name
 * @property int $capacity
 * @property int $current_enrollment
 * @property string $academic_year
 * @property bool $is_active
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read AcademicGrade $grade
 * @property-read Collection<int, StudentEnrollment> $enrollments
 * @property-read Collection<int, AcademicSubject> $subjects
 * @property-read Collection<int, AcademicTimetable> $timetables
 * @property-read Collection<int, AcademicTimetableSlot> $timetableSlots
 * @property-read Collection<int, StudentAttendance> $attendances
 * @property-read Collection<int, AcademicExam> $exams
 */
class AcademicSection extends Model
{
    use HasFactory;

    protected $table = 'academic_sections';

    protected $fillable = [
        'academic_grade_id',
        'name',
        'capacity',
        'current_enrollment',
        'academic_year',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'capacity' => 'integer',
            'current_enrollment' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    /**
     * Academic grade (level) this section belongs to.
     *
     * @return BelongsTo<AcademicGrade, $this>
     */
    public function grade(): BelongsTo
    {
        return $this->belongsTo(AcademicGrade::class, 'academic_grade_id');
    }

    /**
     * Student enrollments in this section.
     *
     * @return HasMany<StudentEnrollment, $this>
     */
    public function enrollments(): HasMany
    {
        return $this->hasMany(StudentEnrollment::class, 'academic_section_id');
    }

    /**
     * Subjects taught in this section, along with the assigned teacher.
     *
     * @return BelongsToMany<AcademicSubject, $this>
     */
    public function subjects(): BelongsToMany
    {
        return $this->belongsToMany(AcademicSubject::class, 'academic_section_subject', 'academic_section_id', 'academic_subject_id')
            ->withPivot(['hr_employee_id', 'academic_year'])
            ->withTimestamps();
    }

    /**
     * Timetables configured for this section.
     *
     * @return HasMany<AcademicTimetable, $this>
     */
    public function timetables(): HasMany
    {
        return $this->hasMany(AcademicTimetable::class, 'academic_section_id');
    }

    /**
     * Timetable slots assigned directly to this section.
     *
     * @return HasMany<AcademicTimetableSlot, $this>
     */
    public function timetableSlots(): HasMany
    {
        return $this->hasMany(AcademicTimetableSlot::class, 'academic_section_id');
    }

    /**
     * Attendance records recorded for this section.
     *
     * @return HasMany<StudentAttendance, $this>
     */
    public function attendances(): HasMany
    {
        return $this->hasMany(StudentAttendance::class, 'academic_section_id');
    }

    /**
     * Exams conducted for this section.
     *
     * @return HasMany<AcademicExam, $this>
     */
    public function exams(): HasMany
    {
        return $this->hasMany(AcademicExam::class, 'academic_section_id');
    }

    /**
     * Check if section has available capacity.
     */
    public function hasAvailableSeats(): bool
    {
        return $this->current_enrollment < $this->capacity;
    }
}
