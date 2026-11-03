<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Class StudentAttendance
 *
 * @property int $id
 * @property int $student_enrollment_id
 * @property int $academic_section_id
 * @property int|null $academic_timetable_slot_id
 * @property Carbon $date
 * @property string $status (present, absent, late, excused)
 * @property string|null $notes
 * @property int|null $recorded_by
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read StudentEnrollment $enrollment
 * @property-read AcademicSection $section
 * @property-read AcademicTimetableSlot|null $timetableSlot
 * @property-read User|null $recorder
 */
class StudentAttendance extends Model
{
    use HasFactory;

    protected $table = 'student_attendances';

    protected $fillable = [
        'student_enrollment_id',
        'academic_section_id',
        'academic_timetable_slot_id',
        'date',
        'status',
        'notes',
        'recorded_by',
    ];

    protected function casts(): array
    {
        return [
            'date' => 'date',
        ];
    }

    /**
     * Student enrollment record for this attendance entry.
     *
     * @return BelongsTo<StudentEnrollment, $this>
     */
    public function enrollment(): BelongsTo
    {
        return $this->belongsTo(StudentEnrollment::class, 'student_enrollment_id');
    }

    /**
     * Academic section where attendance was taken.
     *
     * @return BelongsTo<AcademicSection, $this>
     */
    public function section(): BelongsTo
    {
        return $this->belongsTo(AcademicSection::class, 'academic_section_id');
    }

    /**
     * Specific timetable slot period if attendance was recorded per session.
     *
     * @return BelongsTo<AcademicTimetableSlot, $this>
     */
    public function timetableSlot(): BelongsTo
    {
        return $this->belongsTo(AcademicTimetableSlot::class, 'academic_timetable_slot_id');
    }

    /**
     * Teacher or staff member who recorded this attendance.
     *
     * @return BelongsTo<User, $this>
     */
    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }
}
