<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * Class AcademicGrade
 *
 * @property int $id
 * @property string $name
 * @property int $level
 * @property string|null $description
 * @property bool $is_active
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Collection<int, AcademicSection> $sections
 * @property-read Collection<int, AcademicSubject> $subjects
 * @property-read Collection<int, AcademicTimetable> $timetables
 * @property-read Collection<int, AcademicExam> $exams
 * @property-read Collection<int, AcademicGradeScale> $gradeScales
 */
class AcademicGrade extends Model
{
    use HasFactory;

    protected $table = 'academic_grades';

    protected $fillable = [
        'name',
        'level',
        'description',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'level' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    /**
     * Sections (classrooms) belonging to this grade level.
     *
     * @return HasMany<AcademicSection, $this>
     */
    public function sections(): HasMany
    {
        return $this->hasMany(AcademicSection::class, 'academic_grade_id');
    }

    /**
     * Subjects taught in this grade.
     *
     * @return HasMany<AcademicSubject, $this>
     */
    public function subjects(): HasMany
    {
        return $this->hasMany(AcademicSubject::class, 'academic_grade_id');
    }

    /**
     * Timetables configured for this grade.
     *
     * @return HasMany<AcademicTimetable, $this>
     */
    public function timetables(): HasMany
    {
        return $this->hasMany(AcademicTimetable::class, 'academic_grade_id');
    }

    /**
     * Exams conducted for this grade.
     *
     * @return HasMany<AcademicExam, $this>
     */
    public function exams(): HasMany
    {
        return $this->hasMany(AcademicExam::class, 'academic_grade_id');
    }

    /**
     * Grade scales specific to this grade.
     *
     * @return HasMany<AcademicGradeScale, $this>
     */
    public function gradeScales(): HasMany
    {
        return $this->hasMany(AcademicGradeScale::class, 'academic_grade_id');
    }
}
