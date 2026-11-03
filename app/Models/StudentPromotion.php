<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Class StudentPromotion
 *
 * @property int $id
 * @property int $student_enrollment_id
 * @property int $from_academic_section_id
 * @property int|null $to_academic_section_id
 * @property string $from_academic_year
 * @property string $to_academic_year
 * @property string $promotion_type (promotion, repetition, transfer_internal, transfer_external, withdrawal)
 * @property string|null $reason
 * @property Carbon $effective_date
 * @property int|null $approved_by
 * @property Carbon|null $approved_at
 * @property string $status (pending, approved, rejected)
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read StudentEnrollment $enrollment
 * @property-read AcademicSection $fromSection
 * @property-read AcademicSection|null $toSection
 * @property-read User|null $approver
 */
class StudentPromotion extends Model
{
    use HasFactory;

    protected $table = 'student_promotions';

    protected $fillable = [
        'student_enrollment_id',
        'from_academic_section_id',
        'to_academic_section_id',
        'from_academic_year',
        'to_academic_year',
        'promotion_type',
        'reason',
        'effective_date',
        'approved_by',
        'approved_at',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'effective_date' => 'date',
            'approved_at' => 'datetime',
        ];
    }

    /**
     * Associated student enrollment.
     *
     * @return BelongsTo<StudentEnrollment, $this>
     */
    public function enrollment(): BelongsTo
    {
        return $this->belongsTo(StudentEnrollment::class, 'student_enrollment_id');
    }

    /**
     * Original section before promotion/transfer.
     *
     * @return BelongsTo<AcademicSection, $this>
     */
    public function fromSection(): BelongsTo
    {
        return $this->belongsTo(AcademicSection::class, 'from_academic_section_id');
    }

    /**
     * Target section after promotion/transfer.
     *
     * @return BelongsTo<AcademicSection, $this>
     */
    public function toSection(): BelongsTo
    {
        return $this->belongsTo(AcademicSection::class, 'to_academic_section_id');
    }

    /**
     * Administrator who authorized this promotion/action.
     *
     * @return BelongsTo<User, $this>
     */
    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }
}
