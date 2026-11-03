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
 * Class AcademicSubject
 *
 * @property int $id
 * @property int $academic_grade_id
 * @property string $name
 * @property string $code
 * @property string|null $description
 * @property int $max_weekly_periods
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read AcademicGrade $grade
 * @property-read Collection<int, HrEmployee> $teachers
 * @property-read Collection<int, AcademicSection> $sections
 * @property-read Collection<int, AcademicTimetableSlot> $timetableSlots
 * @property-read Collection<int, AcademicExam> $exams
 */
class AcademicSubject extends Model
{
    use HasFactory;

    protected $table = 'academic_subjects';

    protected $fillable = [
        'academic_grade_id',
        'name',
        'code',
        'description',
        'max_weekly_periods',
    ];

    protected function casts(): array
    {
        return [
            'max_weekly_periods' => 'integer',
        ];
    }

    /**
     * The grade level this subject belongs to.
     *
     * @return BelongsTo<AcademicGrade, $this>
     */
    public function grade(): BelongsTo
    {
        return $this->belongsTo(AcademicGrade::class, 'academic_grade_id');
    }

    /**
     * Teachers assigned to teach this subject.
     *
     * @return BelongsToMany<HrEmployee, $this>
     */
    public function teachers(): BelongsToMany
    {
        return $this->belongsToMany(HrEmployee::class, 'academic_teacher_subject', 'academic_subject_id', 'hr_employee_id')
            ->withTimestamps();
    }

    /**
     * Sections that study this subject.
     *
     * @return BelongsToMany<AcademicSection, $this>
     */
    public function sections(): BelongsToMany
    {
        return $this->belongsToMany(AcademicSection::class, 'academic_section_subject', 'academic_subject_id', 'academic_section_id')
            ->withPivot(['hr_employee_id', 'academic_year'])
            ->withTimestamps();
    }

    /**
     * Timetable slots scheduled for this subject.
     *
     * @return HasMany<AcademicTimetableSlot, $this>
     */
    public function timetableSlots(): HasMany
    {
        return $this->hasMany(AcademicTimetableSlot::class, 'academic_subject_id');
    }

    /**
     * Exams conducted for this subject.
     *
     * @return HasMany<AcademicExam, $this>
     */
    public function exams(): HasMany
    {
        return $this->hasMany(AcademicExam::class, 'academic_subject_id');
    }
}
