<?php

namespace App\Policies;

use App\Enums\PublicationStatus;
use App\Models\ContentAssignment;
use App\Models\ContentRevision;
use App\Models\Gallery;
use App\Models\Role;
use App\Models\User;

class GalleryPolicy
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
        return $user->is_active && $user->roles()->whereIn('slug', Role::SLUGS)->exists();
    }

    public function view(User $user, Gallery $gallery): bool
    {
        return $this->isAdministrator($user) || $this->canEditAsEditor($user, $gallery);
    }

    public function create(User $user): bool
    {
        return $user->is_active && $user->roles()->whereIn('slug', Role::SLUGS)->exists();
    }

    public function update(User $user, Gallery $gallery): bool
    {
        return $this->isAdministrator($user) || $this->canEditAsEditor($user, $gallery);
    }

    public function submitForReview(User $user, Gallery $gallery): bool
    {
        if (! $this->isAdministrator($user) && ! $this->canEditAsEditor($user, $gallery)) {
            return false;
        }

        return ! $this->hasPendingRevision($gallery)
            && in_array($gallery->status, [
                PublicationStatus::Draft,
                PublicationStatus::RevisionRequired,
                PublicationStatus::Published,
            ], true);
    }

    public function review(User $user, Gallery $gallery): bool
    {
        return $this->isAdministrator($user)
            && ($gallery->status === PublicationStatus::PendingReview || $this->hasPendingRevision($gallery));
    }

    public function publish(User $user, Gallery $gallery): bool
    {
        if (! $this->isAdministrator($user) || $gallery->status === PublicationStatus::Archived) {
            return false;
        }

        if ($gallery->status === PublicationStatus::PendingReview || $this->hasPendingRevision($gallery)) {
            return true;
        }

        return $gallery->status === PublicationStatus::Draft
            && (int) $gallery->manager_id === (int) $user->getKey();
    }

    public function requestRevision(User $user, Gallery $gallery): bool
    {
        return $this->isAdministrator($user) && $this->hasPendingRevision($gallery);
    }

    public function archive(User $user, Gallery $gallery): bool
    {
        return $this->isAdministrator($user) && $gallery->status === PublicationStatus::Published;
    }

    public function reopen(User $user, Gallery $gallery): bool
    {
        return $this->isAdministrator($user) && $gallery->status === PublicationStatus::Archived;
    }

    private function isAdministrator(User $user): bool
    {
        return $user->is_active && $user->roles()->where('slug', Role::ADMINISTRATOR)->exists();
    }

    private function canEditAsEditor(User $user, Gallery $gallery): bool
    {
        if (! $user->is_active || ! $user->roles()->where('slug', Role::EDITOR)->exists()) {
            return false;
        }

        return (int) $gallery->manager_id === (int) $user->getKey()
            || ContentAssignment::query()
                ->where('content_type', 'gallery')
                ->where('content_id', $gallery->getKey())
                ->where('assigned_to', $user->getKey())
                ->where('status', 'active')
                ->exists();
    }

    private function hasPendingRevision(Gallery $gallery): bool
    {
        return ContentRevision::query()
            ->where('content_type', 'gallery')
            ->where('content_id', $gallery->getKey())
            ->where('status', PublicationStatus::PendingReview->value)
            ->exists();
    }
}
