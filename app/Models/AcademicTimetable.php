<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * Class AcademicTimetable
 *
 * @property int $id
 * @property int $academic_grade_id
 * @property int $academic_section_id
 * @property string $name
 * @property string $academic_year
 * @property string $semester
 * @property string $status (draft, active, archived)
 * @property bool $is_default
 * @property int|null $created_by
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read AcademicGrade $grade
 * @property-read AcademicSection $section
 * @property-read Collection<int, AcademicTimetableSlot> $slots
 * @property-read Collection<int, AcademicTimetableConflict> $conflicts
 * @property-read Collection<int, TimetableChangeRequest> $changeRequests
 * @property-read User|null $creator
 */
class AcademicTimetable extends Model
{
    use HasFactory;

    protected $table = 'academic_timetables';

    protected $fillable = [
        'academic_grade_id',
        'academic_section_id',
        'name',
        'academic_year',
        'semester',
        'status',
        'is_default',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'is_default' => 'boolean',
        ];
    }

    /**
     * Academic grade of this timetable.
     *
     * @return BelongsTo<AcademicGrade, $this>
     */
    public function grade(): BelongsTo
    {
        return $this->belongsTo(AcademicGrade::class, 'academic_grade_id');
    }

    /**
     * Academic section this timetable is structured for.
     *
     * @return BelongsTo<AcademicSection, $this>
     */
    public function section(): BelongsTo
    {
        return $this->belongsTo(AcademicSection::class, 'academic_section_id');
    }

    /**
     * Time slots (periods) belonging to this timetable.
     *
     * @return HasMany<AcademicTimetableSlot, $this>
     */
    public function slots(): HasMany
    {
        return $this->hasMany(AcademicTimetableSlot::class, 'academic_timetable_id');
    }

    /**
     * Conflicts detected for this timetable version.
     *
     * @return HasMany<AcademicTimetableConflict, $this>
     */
    public function conflicts(): HasMany
    {
        return $this->hasMany(AcademicTimetableConflict::class, 'academic_timetable_id');
    }

    /**
     * Modification requests submitted by teachers.
     *
     * @return HasMany<TimetableChangeRequest, $this>
     */
    public function changeRequests(): HasMany
    {
        return $this->hasMany(TimetableChangeRequest::class, 'academic_timetable_id');
    }

    /**
     * User who created this timetable.
     *
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Check if this timetable is active and default for the section.
     */
    public function isActiveDefault(): bool
    {
        return $this->status === 'active' && $this->is_default;
    }
}
