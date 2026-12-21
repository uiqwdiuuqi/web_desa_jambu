<?php

namespace App\Policies;

use App\Enums\PublicationStatus;
use App\Models\ContentAssignment;
use App\Models\ContentRevision;
use App\Models\Role;
use App\Models\Service;
use App\Models\User;

class ServicePolicy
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

    public function view(User $user, Service $service): bool
    {
        return $this->isAdministrator($user) || $this->canEditAsEditor($user, $service);
    }

    public function create(User $user): bool
    {
        return $user->is_active && $user->roles()->whereIn('slug', Role::SLUGS)->exists();
    }

    public function update(User $user, Service $service): bool
    {
        return $this->isAdministrator($user) || $this->canEditAsEditor($user, $service);
    }

    public function submitForReview(User $user, Service $service): bool
    {
        return ($this->isAdministrator($user) || $this->canEditAsEditor($user, $service))
            && in_array($service->status, [PublicationStatus::Draft, PublicationStatus::RevisionRequired, PublicationStatus::Published], true);
    }

    public function review(User $user, Service $service): bool
    {
        return $this->isAdministrator($user) && (
            $service->status === PublicationStatus::PendingReview || $this->hasPendingRevision($service)
        );
    }

    public function publishNew(User $user): bool
    {
        return $this->isAdministrator($user);
    }

    public function publish(User $user, Service $service): bool
    {
        if (! $this->isAdministrator($user)) {
            return false;
        }
        if ($service->status === PublicationStatus::PendingReview || $this->hasPendingRevision($service)) {
            return true;
        }

        $revision = $this->workingRevision($service);
        $ownsDraft = (int) $service->author_id === (int) $user->getKey()
            && in_array($service->status, [PublicationStatus::Draft, PublicationStatus::RevisionRequired], true);
        $ownsRevision = $revision !== null
            && (int) $revision->created_by === (int) $user->getKey()
            && in_array($service->status, [PublicationStatus::Draft, PublicationStatus::RevisionRequired, PublicationStatus::Published], true);

        return $ownsDraft || $ownsRevision;
    }

    public function archive(User $user, Service $service): bool
    {
        return $this->isAdministrator($user) && $service->status === PublicationStatus::Published;
    }

    public function reopen(User $user, Service $service): bool
    {
        return $this->isAdministrator($user) && $service->status === PublicationStatus::Archived;
    }

    private function hasPendingRevision(Service $service): bool
    {
        return ContentRevision::query()->where('content_type', 'service')->where('content_id', $service->getKey())
            ->where('status', PublicationStatus::PendingReview->value)->exists();
    }

    private function workingRevision(Service $service): ?ContentRevision
    {
        return ContentRevision::query()->where('content_type', 'service')->where('content_id', $service->getKey())
            ->whereIn('status', [PublicationStatus::Draft->value, PublicationStatus::RevisionRequired->value])
            ->latest('revision_number')->first();
    }

    private function isAdministrator(User $user): bool
    {
        return $user->is_active && $user->roles()->where('slug', Role::ADMINISTRATOR)->exists();
    }

    private function canEditAsEditor(User $user, Service $service): bool
    {
        if (! $user->is_active || ! $user->roles()->where('slug', Role::EDITOR)->exists()) {
            return false;
        }

        return (int) $service->author_id === (int) $user->getKey()
            || ContentAssignment::query()->where('content_type', 'service')->where('content_id', $service->getKey())
                ->where('assigned_to', $user->getKey())->where('status', 'active')->exists();
    }
}
