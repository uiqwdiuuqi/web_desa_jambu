<?php

namespace App\Models;

use App\Enums\PublicationStatus;
use App\Support\ContentType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ContentRevision extends Model
{
    protected $fillable = ['content_type', 'content_id', 'revision_number', 'snapshot'];

    protected function casts(): array
    {
        return ['snapshot' => 'array', 'status' => PublicationStatus::class, 'revision_number' => 'integer', 'content_id' => 'integer', 'published_at' => 'datetime'];
    }

    protected static function booted(): void
    {
        static::saving(function (self $revision): void {
            ContentType::assertTarget((string) $revision->content_type, (int) $revision->content_id);
        });
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function publisher(): BelongsTo
    {
        return $this->belongsTo(User::class, 'published_by');
    }

    public function announcementMedia(): HasMany
    {
        return $this->hasMany(AnnouncementRevisionMedia::class);
    }

    public function homepageMedia(): HasMany
    {
        return $this->hasMany(HomepageRevisionMedia::class);
    }

    public function isForHomepageSection(HomepageSection $section): bool
    {
        return $this->content_type === 'homepage_section' && (int) $this->content_id === (int) $section->getKey();
    }
}
