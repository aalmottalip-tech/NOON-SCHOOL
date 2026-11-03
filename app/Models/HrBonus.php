<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Class HrBonus
 *
 * @property int $id
 * @property int $hr_employee_id
 * @property int|null $hr_payroll_id
 * @property float $amount
 * @property string $reason
 * @property Carbon|null $date
 * @property int|null $created_by
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read HrEmployee $employee
 * @property-read HrPayroll|null $payroll
 * @property-read User|null $creator
 */
class HrBonus extends Model
{
    use HasFactory;

    protected $table = 'hr_bonuses';

    protected $fillable = [
        'hr_employee_id',
        'hr_payroll_id',
        'amount',
        'reason',
        'date',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'date' => 'date',
        ];
    }

    /**
     * Employee receiving this bonus.
     *
     * @return BelongsTo<HrEmployee, $this>
     */
    public function employee(): BelongsTo
    {
        return $this->belongsTo(HrEmployee::class, 'hr_employee_id');
    }

    /**
     * Payroll cycle this bonus is attached to.
     *
     * @return BelongsTo<HrPayroll, $this>
     */
    public function payroll(): BelongsTo
    {
        return $this->belongsTo(HrPayroll::class, 'hr_payroll_id');
    }

    /**
     * User who created this bonus entry.
     *
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
