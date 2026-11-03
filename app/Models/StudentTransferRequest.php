<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Class StudentTransferRequest
 *
 * @property int $id
 * @property int $student_enrollment_id
 * @property string $direction (in, out)
 * @property string $school_name
 * @property string|null $reason
 * @property array<mixed>|null $documents
 * @property string $status (pending, approved, rejected)
 * @property int|null $reviewed_by
 * @property string|null $review_notes
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read StudentEnrollment $enrollment
 * @property-read User|null $reviewer
 */
class StudentTransferRequest extends Model
{
    use HasFactory;

    protected $table = 'student_transfer_requests';

    protected $fillable = [
        'student_enrollment_id',
        'direction',
        'school_name',
        'reason',
        'documents',
        'status',
        'reviewed_by',
        'review_notes',
    ];

    protected function casts(): array
    {
        return [
            'documents' => 'array',
        ];
    }

    /**
     * Student enrollment associated with this transfer request.
     *
     * @return BelongsTo<StudentEnrollment, $this>
     */
    public function enrollment(): BelongsTo
    {
        return $this->belongsTo(StudentEnrollment::class, 'student_enrollment_id');
    }

    /**
     * Administrator who processed the transfer request.
     *
     * @return BelongsTo<User, $this>
     */
    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }
}
