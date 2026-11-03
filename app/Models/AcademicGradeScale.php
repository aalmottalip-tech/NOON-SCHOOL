<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Class AcademicGradeScale
 *
 * @property int $id
 * @property int|null $academic_grade_id
 * @property float $min_score
 * @property float $max_score
 * @property string $grade_letter
 * @property float $gpa_points
 * @property string|null $description
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read AcademicGrade|null $grade
 */
class AcademicGradeScale extends Model
{
    use HasFactory;

    protected $table = 'academic_grade_scales';

    protected $fillable = [
        'academic_grade_id',
        'min_score',
        'max_score',
        'grade_letter',
        'gpa_points',
        'description',
    ];

    protected function casts(): array
    {
        return [
            'min_score' => 'decimal:2',
            'max_score' => 'decimal:2',
            'gpa_points' => 'decimal:2',
        ];
    }

    /**
     * Specific grade level (if custom scale per grade, or null for global school default).
     *
     * @return BelongsTo<AcademicGrade, $this>
     */
    public function grade(): BelongsTo
    {
        return $this->belongsTo(AcademicGrade::class, 'academic_grade_id');
    }
}
