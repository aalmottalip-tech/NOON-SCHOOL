<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Class AnnouncementBroadcast
 *
 * @property int $id
 * @property string $title
 * @property string $body
 * @property string $audience (all, role_based, grade_based, section_based)
 * @property array<mixed>|null $audience_meta
 * @property int|null $created_by
 * @property Carbon|null $published_at
 * @property Carbon|null $expires_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read User|null $creator
 */
class AnnouncementBroadcast extends Model
{
    use HasFactory;

    protected $table = 'announcement_broadcasts';

    protected $fillable = [
        'title',
        'body',
        'audience',
        'audience_meta',
        'created_by',
        'published_at',
        'expires_at',
    ];

    protected function casts(): array
    {
        return [
            'audience_meta' => 'array',
            'published_at' => 'datetime',
            'expires_at' => 'datetime',
        ];
    }

    /**
     * User who broadcasted the announcement.
     *
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Check if the announcement is currently published and not expired.
     */
    public function isActive(): bool
    {
        $now = now();
        $isPublished = $this->published_at && $this->published_at <= $now;
        $notExpired = ! $this->expires_at || $this->expires_at > $now;

        return $isPublished && $notExpired;
    }
}
