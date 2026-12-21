<?php

namespace App\Policies;

use App\Enums\PublicationStatus;
use App\Models\Agenda;
use App\Models\ContentAssignment;
use App\Models\ContentRevision;
use App\Models\Role;
use App\Models\User;

class AgendaPolicy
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

    public function view(User $user, Agenda $agenda): bool
    {
        return $this->isAdministrator($user) || $this->canEditAsEditor($user, $agenda);
    }

    public function create(User $user): bool
    {
        return $user->is_active && $user->roles()->whereIn('slug', Role::SLUGS)->exists();
    }

    public function update(User $user, Agenda $agenda): bool
    {
        return $this->isAdministrator($user) || $this->canEditAsEditor($user, $agenda);
    }

    public function submitForReview(User $user, Agenda $agenda): bool
    {
        if (! $this->isAdministrator($user) && ! $this->canEditAsEditor($user, $agenda)) {
            return false;
        }

        $hasPendingRevision = ContentRevision::query()->where('content_type', 'agenda')->where('content_id', $agenda->getKey())
            ->where('status', PublicationStatus::PendingReview->value)->exists();

        return ! $hasPendingRevision
            && in_array($agenda->status, [PublicationStatus::Draft, PublicationStatus::RevisionRequired, PublicationStatus::Published], true);
    }

    public function review(User $user, Agenda $agenda): bool
    {
        return $this->isAdministrator($user)
            && ($agenda->status === PublicationStatus::PendingReview
                || ContentRevision::query()->where('content_type', 'agenda')->where('content_id', $agenda->getKey())
                    ->where('status', PublicationStatus::PendingReview->value)->exists());
    }

    public function publishNew(User $user): bool
    {
        return $user->is_active && $user->roles()->whereIn('slug', [Role::ADMINISTRATOR, Role::SUPER_ADMIN])->exists();
    }

    public function publish(User $user, Agenda $agenda): bool
    {
        if (! $this->isAdministrator($user)) {
            return false;
        }

        if ($agenda->status === PublicationStatus::PendingReview || ContentRevision::query()
            ->where('content_type', 'agenda')->where('content_id', $agenda->getKey())
            ->where('status', PublicationStatus::PendingReview->value)->exists()) {
            return true;
        }

        $revision = ContentRevision::query()->where('content_type', 'agenda')->where('content_id', $agenda->getKey())
            ->whereIn('status', [PublicationStatus::Draft->value, PublicationStatus::RevisionRequired->value])
            ->latest('revision_number')->first();
        $ownsDraftRecord = (int) $agenda->author_id === (int) $user->getKey()
            && in_array($agenda->status, [PublicationStatus::Draft, PublicationStatus::RevisionRequired], true);
        $ownsWorkingRevision = $revision !== null
            && (int) $revision->created_by === (int) $user->getKey()
            && in_array($agenda->status, [PublicationStatus::Draft, PublicationStatus::RevisionRequired, PublicationStatus::Published], true);

        return $ownsDraftRecord || $ownsWorkingRevision;
    }

    public function archive(User $user, Agenda $agenda): bool
    {
        return $this->isAdministrator($user) && $agenda->status === PublicationStatus::Published;
    }

    public function reopen(User $user, Agenda $agenda): bool
    {
        return $this->isAdministrator($user) && $agenda->status === PublicationStatus::Archived;
    }

    private function isAdministrator(User $user): bool
    {
        return $user->is_active && $user->roles()->where('slug', Role::ADMINISTRATOR)->exists();
    }

    private function canEditAsEditor(User $user, Agenda $agenda): bool
    {
        if (! $user->is_active || ! $user->roles()->where('slug', Role::EDITOR)->exists()) {
            return false;
        }

        return (int) $agenda->author_id === (int) $user->getKey()
            || ContentAssignment::query()->where('content_type', 'agenda')->where('content_id', $agenda->getKey())
                ->where('assigned_to', $user->getKey())->where('status', 'active')->exists();
    }
}
