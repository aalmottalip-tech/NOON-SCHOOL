<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Class StudentDocument
 *
 * @property int $id
 * @property int $student_enrollment_id
 * @property string $document_type (birth_certificate, passport, transfer_certificate, national_id)
 * @property int $academic_document_id
 * @property bool $is_verified
 * @property int|null $verified_by
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read StudentEnrollment $enrollment
 * @property-read AcademicDocument $document
 * @property-read User|null $verifier
 */
class StudentDocument extends Model
{
    use HasFactory;

    protected $table = 'student_documents';

    protected $fillable = [
        'student_enrollment_id',
        'document_type',
        'academic_document_id',
        'is_verified',
        'verified_by',
    ];

    protected function casts(): array
    {
        return [
            'is_verified' => 'boolean',
        ];
    }

    /**
     * Associated student enrollment record.
     *
     * @return BelongsTo<StudentEnrollment, $this>
     */
    public function enrollment(): BelongsTo
    {
        return $this->belongsTo(StudentEnrollment::class, 'student_enrollment_id');
    }

    /**
     * Physical file document entity.
     *
     * @return BelongsTo<AcademicDocument, $this>
     */
    public function document(): BelongsTo
    {
        return $this->belongsTo(AcademicDocument::class, 'academic_document_id');
    }

    /**
     * Staff/Admin who verified the authenticity of the document.
     *
     * @return BelongsTo<User, $this>
     */
    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }
}
