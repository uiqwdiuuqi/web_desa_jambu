<?php

namespace App\Services;

use App\Enums\PublicationStatus;
use App\Models\ActivityLog;
use App\Models\ContentAssignment;
use App\Models\ContentRevision;
use App\Models\Media;
use App\Models\News;
use App\Models\Role;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use LogicException;

class NewsWorkflowService
{
    public function assertCanEditDraft(User $actor, News $news): void
    {
        $this->assertCanEdit($actor, $news);

        if (! in_array($news->status, [PublicationStatus::Draft, PublicationStatus::RevisionRequired, PublicationStatus::Published], true)) {
            throw new AuthorizationException('This news item is not editable.');
        }
    }

    public function editableRevision(User $actor, News $news): ?ContentRevision
    {
        $this->assertCanEdit($actor, $news);

        if ($news->status !== PublicationStatus::Published) {
            return null;
        }

        return ContentRevision::query()
            ->where('content_type', 'news')
            ->where('content_id', $news->getKey())
            ->whereIn('status', [PublicationStatus::Draft->value, PublicationStatus::RevisionRequired->value])
            ->orderByDesc('revision_number')
            ->first();
    }

    public function previewRevision(News $news): ?ContentRevision
    {
        return ContentRevision::query()
            ->where('content_type', 'news')
            ->where('content_id', $news->getKey())
            ->whereIn('status', [PublicationStatus::Draft->value, PublicationStatus::PendingReview->value, PublicationStatus::RevisionRequired->value])
            ->orderByDesc('revision_number')
            ->first();
    }

    public function applyRevisionSnapshot(News $news, ContentRevision $revision): News
    {
        $snapshot = $revision->snapshot ?? [];

        foreach (['title', 'slug', 'body', 'category_id', 'cover_media_id'] as $attribute) {
            if (array_key_exists($attribute, $snapshot)) {
                $news->setAttribute($attribute, $snapshot[$attribute]);
            }
        }

        $news->setAttribute('status', $revision->status->value);
        $news->unsetRelation('category');
        $news->unsetRelation('coverMedia');

        return $news;
    }

    public function createDraft(User $actor, array $attributes): News
    {
        if (
            ! $actor->is_active
            || ! $actor->roles()->whereIn('slug', Role::SLUGS)->exists()
        ) {
            throw new AuthorizationException('An active content editor account is required.');
        }

        return DB::transaction(function () use ($actor, $attributes): News {
            $news = new News;
            $news->title = $attributes['title'];
            $news->slug = $attributes['slug'];
            $news->body = $attributes['body'];
            $news->category_id = $attributes['category_id'] ?? null;
            $news->author_id = $actor->getKey();
            $news->status = PublicationStatus::Draft;
            $news->save();

            $this->log($actor, $news, 'news.created', [
                'status' => PublicationStatus::Draft->value,
            ]);

            return $news;
        });
    }

    public function updateDraft(User $actor, News $news, array $attributes): News
    {
        return DB::transaction(function () use ($actor, $news, $attributes): News {
            $news = News::query()->lockForUpdate()->findOrFail($news->getKey());
            $this->assertCanEditDraft($actor, $news);

            if ($news->status === PublicationStatus::Published) {
                $revision = $this->editableRevision($actor, $news) ?? $this->createWorkingRevision($actor, $news);
                $revision->snapshot = array_merge($revision->snapshot ?? [], [
                    'title' => $attributes['title'],
                    'slug' => $attributes['slug'],
                    'body' => $attributes['body'],
                    'category_id' => $attributes['category_id'] ?? null,
                ]);
                $revision->save();
                $this->log($actor, $news, 'news.revision_updated', ['revision_id' => $revision->getKey()]);

                return $news->refresh();
            }

            if (! in_array($news->status, [PublicationStatus::Draft, PublicationStatus::RevisionRequired], true)) {
                throw new LogicException('Only a draft or revision-required news item can be edited.');
            }

            $news->title = $attributes['title'];
            $news->slug = $attributes['slug'];
            $news->body = $attributes['body'];
            $news->category_id = $attributes['category_id'] ?? null;
            $news->save();
            $this->log($actor, $news, 'news.updated', ['fields' => ['title', 'slug', 'body', 'category_id']]);

            return $news->refresh();
        });
    }

    public function submitForReview(User $actor, News $news): ContentRevision
    {
        return DB::transaction(function () use ($actor, $news): ContentRevision {
            $news = News::query()->lockForUpdate()->findOrFail($news->getKey());
            $this->assertCanEdit($actor, $news);

            if ($news->status === PublicationStatus::Published) {
                $revision = $this->editableRevision($actor, $news) ?? $this->createWorkingRevision($actor, $news);
                $revision->status = PublicationStatus::PendingReview;
                $revision->save();
            } else {
                if (! in_array($news->status, [PublicationStatus::Draft, PublicationStatus::RevisionRequired], true)) {
                    throw new LogicException('Only a draft or revision-required news item can be submitted.');
                }

                $revision = $this->createWorkingRevision($actor, $news);
                $news->status = PublicationStatus::PendingReview;
                $news->save();
                $revision->status = PublicationStatus::PendingReview;
                $revision->save();
            }

            $this->log($actor, $news, 'news.submitted_for_review', [
                'revision_id' => $revision->getKey(),
                'revision_number' => $revision->revision_number,
            ]);

            return $revision;
        });
    }

    public function requestRevision(User $actor, News $news, string $note): void
    {
        $note = trim($note);
        if ($note === '') {
            throw new LogicException('A revision note is required.');
        }

        DB::transaction(function () use ($actor, $news, $note): void {
            $this->assertCanReview($actor);
            $news = News::query()->lockForUpdate()->findOrFail($news->getKey());
            $wasPublished = $news->status === PublicationStatus::Published;

            if (! $wasPublished && $news->status !== PublicationStatus::PendingReview) {
                throw new LogicException('Only news pending review can be sent back for revision.');
            }

            $revision = $this->latestPendingRevision($news);
            if (! $wasPublished) {
                $news->status = PublicationStatus::RevisionRequired;
            }
            $news->reviewer_id = $actor->getKey();
            $news->save();
            $revision->status = PublicationStatus::RevisionRequired;
            $revision->save();

            $this->log($actor, $news, 'news.revision_requested', [
                'revision_id' => $revision->getKey(),
                'note' => $note,
            ]);
        });
    }

    public function publish(User $actor, News $news): void
    {
        DB::transaction(function () use ($actor, $news): void {
            $news = News::query()->lockForUpdate()->findOrFail($news->getKey());

            $pendingRevision = ContentRevision::query()
                ->where('content_type', 'news')
                ->where('content_id', $news->getKey())
                ->where('status', PublicationStatus::PendingReview->value)
                ->orderByDesc('revision_number')
                ->first();

            if ($news->status === PublicationStatus::PendingReview || ($news->status === PublicationStatus::Published && $pendingRevision)) {
                $this->assertCanReview($actor);
                $revision = $pendingRevision ?? $this->latestPendingRevision($news);
            } else {
                $workingRevision = $news->status === PublicationStatus::Published
                    ? $this->editableRevision($actor, $news)
                    : null;
                $isSuperAdmin = $actor->roles()->where('slug', Role::SUPER_ADMIN)->exists();
                $isAdministrator = $actor->roles()->where('slug', Role::ADMINISTRATOR)->exists();
                $hasOwnDraft = (int) $news->author_id === (int) $actor->getKey()
                    && in_array($news->status, [PublicationStatus::Draft, PublicationStatus::RevisionRequired], true);
                $hasOwnPublishedRevision = $news->status === PublicationStatus::Published
                    && $workingRevision !== null
                    && $workingRevision->created_by === $actor->getKey();
                $canPublishDirectly = $actor->is_active
                    && ($isSuperAdmin || ($isAdministrator && ($hasOwnDraft || $hasOwnPublishedRevision)));

                if (! $canPublishDirectly) {
                    throw new AuthorizationException('This content cannot be published directly by this account.');
                }

                $revision = $workingRevision ?? $this->createWorkingRevision($actor, $news);
            }

            $snapshot = $revision->snapshot ?? [];
            $coverMediaId = $snapshot['cover_media_id'] ?? null;

            if ($coverMediaId !== null) {
                $media = Media::query()->lockForUpdate()->findOrFail($coverMediaId);

                if ($media->disk !== 'local' || ! Storage::disk('local')->exists($media->path) || ! in_array($media->status, ['pending_review', 'approved'], true)) {
                    throw new LogicException('The news cover is unavailable or cannot be approved.');
                }

                $wasPendingReview = $media->status === 'pending_review';
                $media->status = 'approved';
                $media->visibility = 'public';
                $media->save();

                if ($wasPendingReview) {
                    $mediaLog = new ActivityLog([
                        'action' => 'media.approved',
                        'subject_type' => 'media',
                        'subject_id' => $media->getKey(),
                        'metadata' => ['news_id' => $news->getKey()],
                    ]);
                    $mediaLog->actor_id = $actor->getKey();
                    $mediaLog->save();
                }
            }

            foreach (['title', 'slug', 'body', 'category_id'] as $field) {
                if (array_key_exists($field, $snapshot)) {
                    $news->{$field} = $snapshot[$field];
                }
            }
            $news->cover_media_id = $coverMediaId;
            $news->status = PublicationStatus::Published;
            $news->reviewer_id = $actor->getKey();
            $news->published_at = now();
            $news->save();

            if (isset($snapshot['tag_ids']) && is_array($snapshot['tag_ids'])) {
                $news->tags()->sync($snapshot['tag_ids']);
            }

            ContentRevision::query()
                ->where('content_type', 'news')
                ->where('content_id', $news->getKey())
                ->where('status', PublicationStatus::Published->value)
                ->whereKeyNot($revision->getKey())
                ->update(['status' => PublicationStatus::Archived->value]);

            $revision->snapshot = array_merge($snapshot, ['cover_media_id' => $coverMediaId]);
            $revision->status = PublicationStatus::Published;
            $revision->published_by = $actor->getKey();
            $revision->published_at = now();
            $revision->save();

            $this->log($actor, $news, 'news.published', [
                'revision_id' => $revision->getKey(),
                'revision_number' => $revision->revision_number,
            ]);
        });
    }

    public function archive(User $actor, News $news): void
    {
        DB::transaction(function () use ($actor, $news): void {
            $this->assertCanReview($actor);

            $news = News::query()
                ->lockForUpdate()
                ->findOrFail($news->getKey());

            if ($news->status !== PublicationStatus::Published) {
                throw new LogicException('Only published news can be archived.');
            }

            $news->status = PublicationStatus::Archived;
            $news->save();

            $this->log($actor, $news, 'news.archived', []);
        });
    }

    public function reopen(User $actor, News $news): void
    {
        DB::transaction(function () use ($actor, $news): void {
            $this->assertCanReview($actor);
            $news = News::query()->lockForUpdate()->findOrFail($news->getKey());

            if ($news->status !== PublicationStatus::Archived) {
                throw new LogicException('Only archived news can be reopened.');
            }

            $news->status = PublicationStatus::Draft;
            $news->reviewer_id = $actor->getKey();
            $news->save();
            $this->log($actor, $news, 'news.reopened_as_draft', []);
        });
    }

    private function assertCanEdit(User $actor, News $news): void
    {
        if (! $actor->is_active) {
            throw new AuthorizationException('An active account is required.');
        }

        if ($actor->roles()->where('slug', Role::SUPER_ADMIN)->exists()) {
            return;
        }

        if ($actor->roles()->where('slug', Role::ADMINISTRATOR)->exists()) {
            return;
        }

        $isAdministrator = $actor->roles()
            ->where('slug', Role::ADMINISTRATOR)
            ->exists();

        $isEditor = $actor->roles()
            ->where('slug', Role::EDITOR)
            ->exists();

        $ownsNews = (int) $news->author_id === (int) $actor->getKey();

        if ($isAdministrator && $ownsNews) {
            return;
        }

        $hasAssignment = $isEditor && ContentAssignment::query()
            ->where('content_type', 'news')
            ->where('content_id', $news->getKey())
            ->where('assigned_to', $actor->getKey())
            ->where('status', 'active')
            ->exists();

        if ($isEditor && ($ownsNews || $hasAssignment)) {
            return;
        }

        throw new AuthorizationException('You may only edit your own or assigned news.');
    }

    private function assertCanReview(User $actor): void
    {
        if (
            ! $actor->is_active
            || ! $actor->roles()
                ->whereIn('slug', [Role::ADMINISTRATOR, Role::SUPER_ADMIN])
                ->exists()
        ) {
            throw new AuthorizationException('Only an active Administrator or Super Admin may review news.');
        }
    }

    private function createWorkingRevision(User $actor, News $news): ContentRevision
    {
        $latestRevisionNumber = (int) ContentRevision::query()
            ->where('content_type', 'news')
            ->where('content_id', $news->getKey())
            ->max('revision_number');

        $hasPublishedSnapshot = ContentRevision::query()
            ->where('content_type', 'news')
            ->where('content_id', $news->getKey())
            ->where('status', PublicationStatus::Published->value)
            ->exists();

        if ($news->status === PublicationStatus::Published && ! $hasPublishedSnapshot) {
            $publishedSnapshot = new ContentRevision([
                'content_type' => 'news',
                'content_id' => $news->getKey(),
                'revision_number' => ++$latestRevisionNumber,
                'snapshot' => [
                    'title' => $news->title,
                    'slug' => $news->slug,
                    'body' => $news->body,
                    'category_id' => $news->category_id,
                    'cover_media_id' => $news->cover_media_id,
                    'tag_ids' => $news->tags()->pluck('tags.id')->all(),
                ],
            ]);
            $publishedSnapshot->created_by = $news->author_id;
            $publishedSnapshot->published_by = $news->reviewer_id;
            $publishedSnapshot->published_at = $news->published_at;
            $publishedSnapshot->status = PublicationStatus::Published;
            $publishedSnapshot->save();
        }

        $revisionNumber = $latestRevisionNumber + 1;

        $revision = new ContentRevision([
            'content_type' => 'news',
            'content_id' => $news->getKey(),
            'revision_number' => $revisionNumber,
            'snapshot' => [
                'title' => $news->title,
                'slug' => $news->slug,
                'body' => $news->body,
                'category_id' => $news->category_id,
                'cover_media_id' => $news->cover_media_id,
                'tag_ids' => $news->tags()->pluck('tags.id')->all(),
            ],
        ]);
        $revision->created_by = $actor->getKey();
        $revision->status = PublicationStatus::Draft;
        $revision->save();

        return $revision;
    }

    private function latestPendingRevision(News $news): ContentRevision
    {
        $revision = ContentRevision::query()
            ->where('content_type', 'news')
            ->where('content_id', $news->getKey())
            ->orderByDesc('revision_number')
            ->lockForUpdate()
            ->first();

        if (! $revision || $revision->status !== PublicationStatus::PendingReview) {
            throw new LogicException('A pending content revision is required for this review action.');
        }

        return $revision;
    }

    private function log(User $actor, News $news, string $action, array $metadata): void
    {
        $log = new ActivityLog([
            'action' => $action,
            'subject_type' => 'news',
            'subject_id' => $news->getKey(),
            'metadata' => $metadata,
        ]);

        $log->actor_id = $actor->getKey();
        $log->save();
    }
}
