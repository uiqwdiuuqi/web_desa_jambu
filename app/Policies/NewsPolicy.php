<?php

namespace App\Policies;

use App\Enums\PublicationStatus;
use App\Models\ContentAssignment;
use App\Models\ContentRevision;
use App\Models\News;
use App\Models\Role;
use App\Models\User;

class NewsPolicy
{
    public function before(User $user): ?bool
    {
        if (! $user->is_active) {
            return false;
        }

        return $user->roles()->where('slug', Role::SUPER_ADMIN)->exists() ? true : null;
    }

    public function viewAny(User $user): bool
    {
        return $user->roles()->whereIn('slug', Role::SLUGS)->exists();
    }

    public function view(User $user, News $news): bool
    {
        return $this->isAdministrator($user) || $this->canEditAsEditor($user, $news);
    }

    public function create(User $user): bool
    {
        return $user->roles()->whereIn('slug', Role::SLUGS)->exists();
    }

    public function update(User $user, News $news): bool
    {
        return $this->isAdministrator($user) || $this->canEditAsEditor($user, $news);
    }

    public function submitForReview(User $user, News $news): bool
    {
        return $this->isAdministrator($user) || $this->canEditAsEditor($user, $news);
    }

    public function review(User $user, News $news): bool
    {
        return $this->isAdministrator($user);
    }

    public function publish(User $user, News $news): bool
    {
        if ($this->isAdministrator($user)) {
            if ($news->status === PublicationStatus::PendingReview) {
                return true;
            }

            $revisionStatus = ContentRevision::query()
                ->where('content_type', 'news')
                ->where('content_id', $news->getKey())
                ->latest('revision_number')
                ->value('status');

            if ($news->status === PublicationStatus::Published && $revisionStatus === PublicationStatus::PendingReview->value) {
                return true;
            }

            return (int) $news->author_id === (int) $user->getKey()
                && (in_array($news->status, [PublicationStatus::Draft, PublicationStatus::RevisionRequired], true)
                    || ($news->status === PublicationStatus::Published
                        && in_array($revisionStatus, [PublicationStatus::Draft->value, PublicationStatus::RevisionRequired->value], true)));
        }

        return false;
    }

    public function archive(User $user, News $news): bool
    {
        return $this->isAdministrator($user) && $news->status === PublicationStatus::Published;
    }

    private function isAdministrator(User $user): bool
    {
        return $user->roles()->where('slug', Role::ADMINISTRATOR)->exists();
    }

    private function canEditAsEditor(User $user, News $news): bool
    {
        if (! $user->roles()->where('slug', Role::EDITOR)->exists()) {
            return false;
        }

        return (int) $news->author_id === (int) $user->getKey()
            || ContentAssignment::query()
                ->where('content_type', 'news')
                ->where('content_id', $news->getKey())
                ->where('assigned_to', $user->getKey())
                ->where('status', 'active')
                ->exists();
    }
}
