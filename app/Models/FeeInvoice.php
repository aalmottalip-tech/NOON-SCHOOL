<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * Class FeeInvoice
 *
 * @property int $id
 * @property int $student_enrollment_id
 * @property int|null $guardian_id
 * @property string $invoice_number
 * @property float $total_amount
 * @property float $paid_amount
 * @property Carbon $due_date
 * @property string $status (paid, unpaid, partial)
 * @property string $academic_year
 * @property string $semester
 * @property string|null $description
 * @property int|null $created_by
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read float $remaining_balance
 * @property-read StudentEnrollment $enrollment
 * @property-read User|null $guardian
 * @property-read Collection<int, FeePayment> $payments
 * @property-read User|null $creator
 */
class FeeInvoice extends Model
{
    use HasFactory;

    protected $table = 'fee_invoices';

    protected $fillable = [
        'student_enrollment_id',
        'guardian_id',
        'invoice_number',
        'total_amount',
        'paid_amount',
        'due_date',
        'status',
        'academic_year',
        'semester',
        'description',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'total_amount' => 'decimal:2',
            'paid_amount' => 'decimal:2',
            'due_date' => 'date',
        ];
    }

    /**
     * Remaining balance attribute.
     *
     * @return Attribute<float, never>
     */
    protected function remainingBalance(): Attribute
    {
        return Attribute::make(
            get: fn () => max(0, (float) $this->total_amount - (float) $this->paid_amount),
        );
    }

    /**
     * The student enrollment this fee invoice is issued for.
     *
     * @return BelongsTo<StudentEnrollment, $this>
     */
    public function enrollment(): BelongsTo
    {
        return $this->belongsTo(StudentEnrollment::class, 'student_enrollment_id');
    }

    /**
     * Guardian responsible for this invoice payment.
     *
     * @return BelongsTo<User, $this>
     */
    public function guardian(): BelongsTo
    {
        return $this->belongsTo(User::class, 'guardian_id');
    }

    /**
     * Payments made against this invoice.
     *
     * @return HasMany<FeePayment, $this>
     */
    public function payments(): HasMany
    {
        return $this->hasMany(FeePayment::class, 'fee_invoice_id');
    }

    /**
     * Accountant / Administrator who generated the invoice.
     *
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Check if invoice is fully paid.
     */
    public function isPaid(): bool
    {
        return $this->status === 'paid' || $this->paid_amount >= $this->total_amount;
    }

    /**
     * Check if invoice is overdue.
     */
    public function isOverdue(): bool
    {
        return ! $this->isPaid() && $this->due_date->isPast();
    }
}
