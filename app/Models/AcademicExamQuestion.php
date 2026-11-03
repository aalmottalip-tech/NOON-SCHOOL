<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Class AcademicExamQuestion
 *
 * @property int $id
 * @property int $academic_exam_id
 * @property string $question_text
 * @property string $question_type (mcq, true_false, essay, short_answer)
 * @property array<mixed>|null $options
 * @property string|null $correct_answer
 * @property float $score
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read AcademicExam $exam
 */
class AcademicExamQuestion extends Model
{
    use HasFactory;

    protected $table = 'academic_exam_questions';

    protected $fillable = [
        'academic_exam_id',
        'question_text',
        'question_type',
        'options',
        'correct_answer',
        'score',
    ];

    protected function casts(): array
    {
        return [
            'options' => 'array',
            'score' => 'decimal:2',
        ];
    }

    /**
     * Parent exam.
     *
     * @return BelongsTo<AcademicExam, $this>
     */
    public function exam(): BelongsTo
    {
        return $this->belongsTo(AcademicExam::class, 'academic_exam_id');
    }
}
