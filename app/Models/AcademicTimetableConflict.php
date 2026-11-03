<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Class AcademicTimetableConflict
 *
 * @property int $id
 * @property int $academic_timetable_id
 * @property string $conflict_type (teacher_double_booking, section_double_booking, teacher_unavailable, section_overload)
 * @property string $description
 * @property bool $resolved
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read AcademicTimetable $timetable
 */
class AcademicTimetableConflict extends Model
{
    use HasFactory;

    protected $table = 'academic_timetable_conflicts';

    protected $fillable = [
        'academic_timetable_id',
        'conflict_type',
        'description',
        'resolved',
    ];

    protected function casts(): array
    {
        return [
            'resolved' => 'boolean',
        ];
    }

    /**
     * Timetable where conflict was identified.
     *
     * @return BelongsTo<AcademicTimetable, $this>
     */
    public function timetable(): BelongsTo
    {
        return $this->belongsTo(AcademicTimetable::class, 'academic_timetable_id');
    }
}
