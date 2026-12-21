<?php

namespace App\Policies;

use App\Enums\PublicationStatus;
use App\Models\Announcement;
use App\Models\ContentAssignment;
use App\Models\ContentRevision;
use App\Models\Role;
use App\Models\User;

class AnnouncementPolicy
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

    public function view(User $user, Announcement $announcement): bool
    {
        return $this->isAdministrator($user) || $this->canEditAsEditor($user, $announcement);
    }

    public function create(User $user): bool
    {
        return $user->is_active && $user->roles()->whereIn('slug', Role::SLUGS)->exists();
    }

    public function update(User $user, Announcement $announcement): bool
    {
        return $this->isAdministrator($user) || $this->canEditAsEditor($user, $announcement);
    }

    public function submitForReview(User $user, Announcement $announcement): bool
    {
        if (! $this->isAdministrator($user) && ! $this->canEditAsEditor($user, $announcement)) {
            return false;
        }

        return in_array($announcement->status, [PublicationStatus::Draft, PublicationStatus::RevisionRequired, PublicationStatus::Published], true);
    }

    public function review(User $user, Announcement $announcement): bool
    {
        return $this->isAdministrator($user) && (
            $announcement->status === PublicationStatus::PendingReview
            || ($announcement->status === PublicationStatus::Published && $this->hasPendingRevision($announcement))
        );
    }

    public function publishNew(User $user): bool
    {
        return $user->is_active && $user->roles()->whereIn('slug', [Role::ADMINISTRATOR, Role::SUPER_ADMIN])->exists();
    }
    public function publish(User $user, Announcement $announcement): bool
    {
        if (! $this->isAdministrator($user)) {
            return false;
        }

        if ($announcement->status === PublicationStatus::PendingReview || $this->hasPendingRevision($announcement)) {
            return true;
        }

        $revision = $this->editableRevision($announcement);
        $isOwnContent = (int) $announcement->author_id === (int) $user->getKey();
        $hasOwnRevision = $revision !== null && (int) $revision->created_by === (int) $user->getKey();

        return ($isOwnContent && in_array($announcement->status, [PublicationStatus::Draft, PublicationStatus::RevisionRequired], true))
            || ($announcement->status === PublicationStatus::Published && $hasOwnRevision);
    }

    public function archive(User $user, Announcement $announcement): bool
    {
        return $this->isAdministrator($user) && $announcement->status === PublicationStatus::Published;
    }

    public function reopen(User $user, Announcement $announcement): bool
    {
        return $this->isAdministrator($user) && $announcement->status === PublicationStatus::Archived;
    }

    private function hasPendingRevision(Announcement $announcement): bool
    {
        return ContentRevision::query()
            ->where('content_type', 'announcement')
            ->where('content_id', $announcement->getKey())
            ->where('status', PublicationStatus::PendingReview->value)
            ->exists();
    }

    private function editableRevision(Announcement $announcement): ?ContentRevision
    {
        return ContentRevision::query()
            ->where('content_type', 'announcement')
            ->where('content_id', $announcement->getKey())
            ->whereIn('status', [PublicationStatus::Draft->value, PublicationStatus::RevisionRequired->value])
            ->latest('revision_number')
            ->first();
    }

    private function isAdministrator(User $user): bool
    {
        return $user->is_active && $user->roles()->where('slug', Role::ADMINISTRATOR)->exists();
    }

    private function canEditAsEditor(User $user, Announcement $announcement): bool
    {
        if (! $user->is_active || ! $user->roles()->where('slug', Role::EDITOR)->exists()) {
            return false;
        }

        return (int) $announcement->author_id === (int) $user->getKey()
            || ContentAssignment::query()
                ->where('content_type', 'announcement')
                ->where('content_id', $announcement->getKey())
                ->where('assigned_to', $user->getKey())
                ->where('status', 'active')
                ->exists();
    }
}
