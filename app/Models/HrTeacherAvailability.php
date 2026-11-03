<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Class HrTeacherAvailability
 *
 * @property int $id
 * @property int $hr_employee_id
 * @property string $day_of_week (sunday, monday, tuesday, wednesday, thursday)
 * @property int $period_number
 * @property string|null $reason
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read HrEmployee $teacher
 */
class HrTeacherAvailability extends Model
{
    use HasFactory;

    protected $table = 'hr_teacher_availabilities';

    protected $fillable = [
        'hr_employee_id',
        'day_of_week',
        'period_number',
        'reason',
    ];

    /**
     * Teacher (employee) this blackout/availability slot belongs to.
     *
     * @return BelongsTo<HrEmployee, $this>
     */
    public function teacher(): BelongsTo
    {
        return $this->belongsTo(HrEmployee::class, 'hr_employee_id');
    }
}
