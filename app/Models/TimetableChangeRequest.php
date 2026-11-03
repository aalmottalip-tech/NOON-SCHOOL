<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Class TimetableChangeRequest
 *
 * @property int $id
 * @property int $academic_timetable_id
 * @property int $hr_employee_id
 * @property string $proposed_change
 * @property string $status (pending, approved, rejected)
 * @property int|null $reviewed_by
 * @property string|null $review_notes
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read AcademicTimetable $timetable
 * @property-read HrEmployee $teacher
 * @property-read User|null $reviewer
 */
class TimetableChangeRequest extends Model
{
    use HasFactory;

    protected $table = 'timetable_change_requests';

    protected $fillable = [
        'academic_timetable_id',
        'hr_employee_id',
        'proposed_change',
        'status',
        'reviewed_by',
        'review_notes',
    ];

    /**
     * Timetable subject to the change request.
     *
     * @return BelongsTo<AcademicTimetable, $this>
     */
    public function timetable(): BelongsTo
    {
        return $this->belongsTo(AcademicTimetable::class, 'academic_timetable_id');
    }

    /**
     * Teacher requesting the change.
     *
     * @return BelongsTo<HrEmployee, $this>
     */
    public function teacher(): BelongsTo
    {
        return $this->belongsTo(HrEmployee::class, 'hr_employee_id');
    }

    /**
     * Principal / Supervisor who reviewed the request.
     *
     * @return BelongsTo<User, $this>
     */
    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }
}
