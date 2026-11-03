<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * Class AcademicTimetableSlot
 *
 * @property int $id
 * @property int $academic_timetable_id
 * @property string $day_of_week (sunday, monday, tuesday, wednesday, thursday)
 * @property int $period_number
 * @property string $start_time
 * @property string $end_time
 * @property int|null $academic_subject_id
 * @property int|null $hr_employee_id
 * @property int $academic_section_id
 * @property string|null $room
 * @property bool $is_break
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read AcademicTimetable $timetable
 * @property-read AcademicSubject|null $subject
 * @property-read HrEmployee|null $teacher
 * @property-read AcademicSection $section
 * @property-read Collection<int, StudentAttendance> $attendances
 */
class AcademicTimetableSlot extends Model
{
    use HasFactory;

    protected $table = 'academic_timetable_slots';

    protected $fillable = [
        'academic_timetable_id',
        'day_of_week',
        'period_number',
        'start_time',
        'end_time',
        'academic_subject_id',
        'hr_employee_id',
        'academic_section_id',
        'room',
        'is_break',
    ];

    protected function casts(): array
    {
        return [
            'period_number' => 'integer',
            'is_break' => 'boolean',
        ];
    }

    /**
     * Parent timetable.
     *
     * @return BelongsTo<AcademicTimetable, $this>
     */
    public function timetable(): BelongsTo
    {
        return $this->belongsTo(AcademicTimetable::class, 'academic_timetable_id');
    }

    /**
     * Subject taught in this slot.
     *
     * @return BelongsTo<AcademicSubject, $this>
     */
    public function subject(): BelongsTo
    {
        return $this->belongsTo(AcademicSubject::class, 'academic_subject_id');
    }

    /**
     * Teacher assigned to this slot.
     *
     * @return BelongsTo<HrEmployee, $this>
     */
    public function teacher(): BelongsTo
    {
        return $this->belongsTo(HrEmployee::class, 'hr_employee_id');
    }

    /**
     * Section attending this session.
     *
     * @return BelongsTo<AcademicSection, $this>
     */
    public function section(): BelongsTo
    {
        return $this->belongsTo(AcademicSection::class, 'academic_section_id');
    }

    /**
     * Attendances recorded during this slot.
     *
     * @return HasMany<StudentAttendance, $this>
     */
    public function attendances(): HasMany
    {
        return $this->hasMany(StudentAttendance::class, 'academic_timetable_slot_id');
    }
}
