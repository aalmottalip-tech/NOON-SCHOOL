<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Support\Carbon;

/**
 * Class AcademicDocument
 *
 * @property int $id
 * @property int $document_category_id
 * @property string $title
 * @property string|null $description
 * @property string $file_path
 * @property string $file_type
 * @property int $file_size
 * @property string $visibility (public, admin_only, teachers_only, students_only, guardians_only, specific_users)
 * @property string|null $related_model_type
 * @property int|null $related_model_id
 * @property int|null $uploaded_by
 * @property int $version
 * @property bool $is_archived
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read DocumentCategory $category
 * @property-read Model|null $relatedModel
 * @property-read User|null $uploader
 * @property-read Collection<int, DocumentShare> $shares
 */
class AcademicDocument extends Model
{
    use HasFactory;

    protected $table = 'academic_documents';

    protected $fillable = [
        'document_category_id',
        'title',
        'description',
        'file_path',
        'file_type',
        'file_size',
        'visibility',
        'related_model_type',
        'related_model_id',
        'uploaded_by',
        'version',
        'is_archived',
    ];

    protected function casts(): array
    {
        return [
            'file_size' => 'integer',
            'version' => 'integer',
            'is_archived' => 'boolean',
        ];
    }

    /**
     * Category this document belongs to.
     *
     * @return BelongsTo<DocumentCategory, $this>
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(DocumentCategory::class, 'document_category_id');
    }

    /**
     * Polymorphic relation to related entity (e.g., StudentEnrollment, HrEmployee, AcademicSection).
     *
     * @return MorphTo<Model, $this>
     */
    public function relatedModel(): MorphTo
    {
        return $this->morphTo();
    }

    /**
     * User who uploaded this document.
     *
     * @return BelongsTo<User, $this>
     */
    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    /**
     * Specific shares granted to users.
     *
     * @return HasMany<DocumentShare, $this>
     */
    public function shares(): HasMany
    {
        return $this->hasMany(DocumentShare::class, 'academic_document_id');
    }

    /**
     * Student document records that reference this file.
     *
     * @return HasMany<StudentDocument, $this>
     */
    public function studentDocuments(): HasMany
    {
        return $this->hasMany(StudentDocument::class, 'academic_document_id');
    }
}
