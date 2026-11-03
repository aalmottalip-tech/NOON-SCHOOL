<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * Class HrPayroll
 *
 * @property int $id
 * @property int $hr_employee_id
 * @property int $month
 * @property int $year
 * @property float $base_salary
 * @property float $total_bonuses
 * @property float $total_deductions
 * @property float $net_salary
 * @property string $status (draft, approved, paid)
 * @property int|null $processed_by
 * @property Carbon|null $paid_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read HrEmployee $employee
 * @property-read User|null $processor
 * @property-read Collection<int, HrBonus> $bonuses
 * @property-read Collection<int, HrDeducation> $deductions
 */
class HrPayroll extends Model
{
    use HasFactory;

    protected $table = 'hr_payrolls';

    protected $fillable = [
        'hr_employee_id',
        'month',
        'year',
        'base_salary',
        'total_bonuses',
        'total_deductions',
        'net_salary',
        'status',
        'processed_by',
        'paid_at',
    ];

    protected function casts(): array
    {
        return [
            'base_salary' => 'decimal:2',
            'total_bonuses' => 'decimal:2',
            'total_deductions' => 'decimal:2',
            'net_salary' => 'decimal:2',
            'paid_at' => 'datetime',
        ];
    }

    /**
     * The employee this payroll belongs to.
     *
     * @return BelongsTo<HrEmployee, $this>
     */
    public function employee(): BelongsTo
    {
        return $this->belongsTo(HrEmployee::class, 'hr_employee_id');
    }

    /**
     * The user (accountant/admin) who processed this payroll.
     *
     * @return BelongsTo<User, $this>
     */
    public function processor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'processed_by');
    }

    /**
     * Bonuses included in this payroll.
     *
     * @return HasMany<HrBonus, $this>
     */
    public function bonuses(): HasMany
    {
        return $this->hasMany(HrBonus::class, 'hr_payroll_id');
    }

    /**
     * Deductions included in this payroll.
     *
     * @return HasMany<HrDeducation, $this>
     */
    public function deductions(): HasMany
    {
        return $this->hasMany(HrDeducation::class, 'hr_payroll_id');
    }

    /**
     * Formatted payroll period (YYYY-MM).
     */
    public function period(): string
    {
        return sprintf('%04d-%02d', $this->year, $this->month);
    }

    /**
     * Check if payroll is paid.
     */
    public function isPaid(): bool
    {
        return $this->status === 'paid';
    }

    /**
     * Calculate live salary totals for an employee in a given month/year.
     *
     * @return array<string, float>
     */
    public static function totalsFor(HrEmployee $employee, int $year, int $month): array
    {
        $bonuses = (float) $employee->bonuses()
            ->whereYear('date', $year)
            ->whereMonth('date', $month)
            ->sum('amount');

        $deductions = (float) $employee->deductions()
            ->whereYear('date', $year)
            ->whereMonth('date', $month)
            ->sum('amount');

        $base = (float) ($employee->base_salary ?? 0);

        return [
            'base_salary' => $base,
            'total_bonuses' => $bonuses,
            'total_deductions' => $deductions,
            'net_salary' => $base + $bonuses - $deductions,
        ];
    }
}
