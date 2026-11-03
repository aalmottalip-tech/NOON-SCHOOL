<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * Class StudentEnrollment
 *
 * @property int $id
 * @property int $user_id
 * @property int $academic_section_id
 * @property string $academic_year
 * @property Carbon $enrollment_date
 * @property string $status (active, transferred, withdrawn, graduated, suspended)
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read User $user
 * @property-read AcademicSection $section
 * @property-read Collection<int, StudentAttendance> $attendances
 * @property-read Collection<int, StudentExamResult> $examResults
 * @property-read Collection<int, StudentTermResult> $termResults
 * @property-read Collection<int, FeeInvoice> $feeInvoices
 * @property-read Collection<int, StudentPromotion> $promotions
 * @property-read Collection<int, StudentTransferRequest> $transferRequests
 * @property-read Collection<int, StudentStatusHistory> $statusHistories
 * @property-read Collection<int, StudentDocument> $documents
 */
class StudentEnrollment extends Model
{
    use HasFactory;

    protected $table = 'student_enrollments';

    protected $fillable = [
        'user_id',
        'academic_section_id',
        'academic_year',
        'enrollment_date',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'enrollment_date' => 'date',
        ];
    }

    /**
     * User (student) account.
     *
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * Section the student is enrolled in.
     *
     * @return BelongsTo<AcademicSection, $this>
     */
    public function section(): BelongsTo
    {
        return $this->belongsTo(AcademicSection::class, 'academic_section_id');
    }

    /**
     * Attendance records for this student.
     *
     * @return HasMany<StudentAttendance, $this>
     */
    public function attendances(): HasMany
    {
        return $this->hasMany(StudentAttendance::class, 'student_enrollment_id');
    }

    /**
     * Exam results obtained by this student.
     *
     * @return HasMany<StudentExamResult, $this>
     */
    public function examResults(): HasMany
    {
        return $this->hasMany(StudentExamResult::class, 'student_enrollment_id');
    }

    /**
     * Cumulative term/semester results.
     *
     * @return HasMany<StudentTermResult, $this>
     */
    public function termResults(): HasMany
    {
        return $this->hasMany(StudentTermResult::class, 'student_enrollment_id');
    }

    /**
     * Tuition fee invoices issued for this enrollment.
     *
     * @return HasMany<FeeInvoice, $this>
     */
    public function feeInvoices(): HasMany
    {
        return $this->hasMany(FeeInvoice::class, 'student_enrollment_id');
    }

    /**
     * Promotion and academic progression records.
     *
     * @return HasMany<StudentPromotion, $this>
     */
    public function promotions(): HasMany
    {
        return $this->hasMany(StudentPromotion::class, 'student_enrollment_id');
    }

    /**
     * School transfer requests (incoming or outgoing).
     *
     * @return HasMany<StudentTransferRequest, $this>
     */
    public function transferRequests(): HasMany
    {
        return $this->hasMany(StudentTransferRequest::class, 'student_enrollment_id');
    }

    /**
     * Historical log of enrollment status changes.
     *
     * @return HasMany<StudentStatusHistory, $this>
     */
    public function statusHistories(): HasMany
    {
        return $this->hasMany(StudentStatusHistory::class, 'student_enrollment_id');
    }

    /**
     * Official student documents attached to this enrollment.
     *
     * @return HasMany<StudentDocument, $this>
     */
    public function documents(): HasMany
    {
        return $this->hasMany(StudentDocument::class, 'student_enrollment_id');
    }

    /**
     * Check if enrollment is currently active.
     */
    public function isActive(): bool
    {
        return $this->status === 'active';
    }
}
