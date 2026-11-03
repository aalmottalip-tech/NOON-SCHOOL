<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * Class AcademicExam
 *
 * @property int $id
 * @property int $academic_grade_id
 * @property int $academic_section_id
 * @property int $academic_subject_id
 * @property int $hr_employee_id
 * @property string $title
 * @property string $exam_type (monthly, midterm, final, quiz, assignment)
 * @property float $max_score
 * @property Carbon $exam_date
 * @property int $duration_minutes
 * @property string $academic_year
 * @property string $semester
 * @property string $status (draft, published, archived)
 * @property int|null $created_by
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read AcademicGrade $grade
 * @property-read AcademicSection $section
 * @property-read AcademicSubject $subject
 * @property-read HrEmployee $teacher
 * @property-read Collection<int, AcademicExamQuestion> $questions
 * @property-read Collection<int, StudentExamResult> $results
 * @property-read User|null $creator
 */
class AcademicExam extends Model
{
    use HasFactory;

    protected $table = 'academic_exams';

    protected $fillable = [
        'academic_grade_id',
        'academic_section_id',
        'academic_subject_id',
        'hr_employee_id',
        'title',
        'exam_type',
        'max_score',
        'exam_date',
        'duration_minutes',
        'academic_year',
        'semester',
        'status',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'max_score' => 'decimal:2',
            'exam_date' => 'date',
            'duration_minutes' => 'integer',
        ];
    }

    /**
     * Grade level of the exam.
     *
     * @return BelongsTo<AcademicGrade, $this>
     */
    public function grade(): BelongsTo
    {
        return $this->belongsTo(AcademicGrade::class, 'academic_grade_id');
    }

    /**
     * Section sitting for the exam.
     *
     * @return BelongsTo<AcademicSection, $this>
     */
    public function section(): BelongsTo
    {
        return $this->belongsTo(AcademicSection::class, 'academic_section_id');
    }

    /**
     * Subject evaluated in this exam.
     *
     * @return BelongsTo<AcademicSubject, $this>
     */
    public function subject(): BelongsTo
    {
        return $this->belongsTo(AcademicSubject::class, 'academic_subject_id');
    }

    /**
     * Teacher who prepared and administers this exam.
     *
     * @return BelongsTo<HrEmployee, $this>
     */
    public function teacher(): BelongsTo
    {
        return $this->belongsTo(HrEmployee::class, 'hr_employee_id');
    }

    /**
     * Questions belonging to this exam.
     *
     * @return HasMany<AcademicExamQuestion, $this>
     */
    public function questions(): HasMany
    {
        return $this->hasMany(AcademicExamQuestion::class, 'academic_exam_id');
    }

    /**
     * Student scores and results recorded for this exam.
     *
     * @return HasMany<StudentExamResult, $this>
     */
    public function results(): HasMany
    {
        return $this->hasMany(StudentExamResult::class, 'academic_exam_id');
    }

    /**
     * User who created the exam record.
     *
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Check if the exam results are published.
     */
    public function isPublished(): bool
    {
        return $this->status === 'published';
    }
}
