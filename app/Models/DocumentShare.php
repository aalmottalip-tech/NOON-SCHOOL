<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Class DocumentShare
 *
 * @property int $id
 * @property int $academic_document_id
 * @property int $user_id
 * @property bool $can_download
 * @property int|null $shared_by
 * @property Carbon $shared_at
 * @property Carbon|null $expires_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read AcademicDocument $document
 * @property-read User $user
 * @property-read User|null $sharedBy
 */
class DocumentShare extends Model
{
    use HasFactory;

    protected $table = 'document_shares';

    protected $fillable = [
        'academic_document_id',
        'user_id',
        'can_download',
        'shared_by',
        'shared_at',
        'expires_at',
    ];

    protected function casts(): array
    {
        return [
            'can_download' => 'boolean',
            'shared_at' => 'datetime',
            'expires_at' => 'datetime',
        ];
    }

    /**
     * Shared document.
     *
     * @return BelongsTo<AcademicDocument, $this>
     */
    public function document(): BelongsTo
    {
        return $this->belongsTo(AcademicDocument::class, 'academic_document_id');
    }

    /**
     * User who is granted access to the document.
     *
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * User who granted the access share.
     *
     * @return BelongsTo<User, $this>
     */
    public function sharedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'shared_by');
    }

    /**
     * Check if share is currently valid and unexpired.
     */
    public function isValid(): bool
    {
        return ! $this->expires_at || $this->expires_at->isFuture();
    }
}
