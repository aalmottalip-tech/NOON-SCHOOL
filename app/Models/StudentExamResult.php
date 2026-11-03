<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Class StudentExamResult
 *
 * @property int $id
 * @property int $academic_exam_id
 * @property int $student_enrollment_id
 * @property float $score_obtained
 * @property string|null $grade_letter
 * @property string|null $remarks
 * @property int|null $graded_by
 * @property Carbon|null $graded_at
 * @property bool $is_published
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read float $percentage
 * @property-read AcademicExam $exam
 * @property-read StudentEnrollment $enrollment
 * @property-read User|null $grader
 */
class StudentExamResult extends Model
{
    use HasFactory;

    protected $table = 'student_exam_results';

    protected $fillable = [
        'academic_exam_id',
        'student_enrollment_id',
        'score_obtained',
        'grade_letter',
        'remarks',
        'graded_by',
        'graded_at',
        'is_published',
    ];

    protected function casts(): array
    {
        return [
            'score_obtained' => 'decimal:2',
            'graded_at' => 'datetime',
            'is_published' => 'boolean',
        ];
    }

    /**
     * Percentage achieved relative to max score.
     *
     * @return Attribute<float, never>
     */
    protected function percentage(): Attribute
    {
        return Attribute::make(
            get: function () {
                $max = (float) ($this->exam?->max_score ?? 100);

                return $max > 0 ? round(((float) $this->score_obtained / $max) * 100, 2) : 0;
            }
        );
    }

    /**
     * Exam for which this result was scored.
     *
     * @return BelongsTo<AcademicExam, $this>
     */
    public function exam(): BelongsTo
    {
        return $this->belongsTo(AcademicExam::class, 'academic_exam_id');
    }

    /**
     * Student enrollment associated with this score.
     *
     * @return BelongsTo<StudentEnrollment, $this>
     */
    public function enrollment(): BelongsTo
    {
        return $this->belongsTo(StudentEnrollment::class, 'student_enrollment_id');
    }

    /**
     * Teacher or staff who graded this exam.
     *
     * @return BelongsTo<User, $this>
     */
    public function grader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'graded_by');
    }
}
