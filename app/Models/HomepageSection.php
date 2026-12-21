<?php

namespace App\Models;

use App\Enums\PublicationStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class HomepageSection extends Model
{
    public const KEYS = ['hero', 'village_greeting', 'village_profile', 'statistics', 'services', 'news', 'announcements', 'agendas', 'potentials', 'gallery', 'contact'];

    protected $fillable = ['section_key'];

    protected static function booted(): void
    {
        static::saving(function (self $section): void {
            if ($section->published_revision_id === null) {
                return;
            }
            $revision = ContentRevision::query()->find($section->published_revision_id);
            if (! $revision || ! $revision->isForHomepageSection($section) || $revision->status !== PublicationStatus::Published) {
                throw new InvalidArgumentException('Published homepage revision must belong to this section and be Published.');
            }
        });
    }

    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function publishedRevision(): BelongsTo
    {
        return $this->belongsTo(ContentRevision::class, 'published_revision_id');
    }

    public function revisions(): HasMany
    {
        return $this->hasMany(ContentRevision::class, 'content_id')->where('content_type', 'homepage_section');
    }

    public function publishRevision(ContentRevision $revision, User $actor): void
    {
        if (! $revision->isForHomepageSection($this)) {
            throw new InvalidArgumentException('Revision does not belong to this homepage section.');
        }
        DB::transaction(function () use ($revision, $actor): void {
            $section = self::query()->lockForUpdate()->findOrFail($this->getKey());
            if (! $revision->isForHomepageSection($section)) {
                throw new InvalidArgumentException('Revision does not belong to this homepage section.');
            }
            $previousRevisionId = $section->published_revision_id;
            if ($previousRevisionId) {
                $previous = ContentRevision::query()->find($previousRevisionId);
                if ($previous) {
                    $previous->status = PublicationStatus::Archived;
                    $previous->save();
                }
            }
            $revision->status = PublicationStatus::Published;
            $revision->published_by = $actor->getKey();
            $revision->published_at = now();
            $revision->save();
            $section->published_revision_id = $revision->getKey();
            $section->updated_by = $actor->getKey();
            $section->save();
            $log = new ActivityLog(['action' => 'homepage_revision.published', 'subject_type' => 'homepage_section', 'subject_id' => $section->getKey(), 'metadata' => ['previous_revision_id' => $previousRevisionId, 'published_revision_id' => $revision->getKey()]]);
            $log->actor_id = $actor->getKey();
            $log->save();
            $this->setRawAttributes($section->getAttributes(), true);
        });
    }
}
