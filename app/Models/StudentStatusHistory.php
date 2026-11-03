<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Class StudentStatusHistory
 *
 * @property int $id
 * @property int $student_enrollment_id
 * @property string $status
 * @property int|null $changed_by
 * @property Carbon $changed_at
 * @property string|null $notes
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read StudentEnrollment $enrollment
 * @property-read User|null $changer
 */
class StudentStatusHistory extends Model
{
    use HasFactory;

    protected $table = 'student_status_histories';

    protected $fillable = [
        'student_enrollment_id',
        'status',
        'changed_by',
        'changed_at',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'changed_at' => 'datetime',
        ];
    }

    /**
     * Enrollment record being tracked.
     *
     * @return BelongsTo<StudentEnrollment, $this>
     */
    public function enrollment(): BelongsTo
    {
        return $this->belongsTo(StudentEnrollment::class, 'student_enrollment_id');
    }

    /**
     * User who executed the status change.
     *
     * @return BelongsTo<User, $this>
     */
    public function changer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'changed_by');
    }
}
