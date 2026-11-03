<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Class StudentTermResult
 *
 * @property int $id
 * @property int $student_enrollment_id
 * @property string $academic_year
 * @property string $semester
 * @property float $total_score
 * @property float $average
 * @property float $gpa
 * @property int|null $rank_in_section
 * @property string $status (passed, failed)
 * @property Carbon|null $computed_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read StudentEnrollment $enrollment
 */
class StudentTermResult extends Model
{
    use HasFactory;

    protected $table = 'student_term_results';

    protected $fillable = [
        'student_enrollment_id',
        'academic_year',
        'semester',
        'total_score',
        'average',
        'gpa',
        'rank_in_section',
        'status',
        'computed_at',
    ];

    protected function casts(): array
    {
        return [
            'total_score' => 'decimal:2',
            'average' => 'decimal:2',
            'gpa' => 'decimal:2',
            'rank_in_section' => 'integer',
            'computed_at' => 'datetime',
        ];
    }

    /**
     * Student enrollment associated with this term evaluation.
     *
     * @return BelongsTo<StudentEnrollment, $this>
     */
    public function enrollment(): BelongsTo
    {
        return $this->belongsTo(StudentEnrollment::class, 'student_enrollment_id');
    }

    /**
     * Check if student passed the term.
     */
    public function isPassed(): bool
    {
        return $this->status === 'passed';
    }
}
