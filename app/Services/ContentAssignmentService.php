<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\ContentAssignment;
use App\Models\User;
use App\Support\ContentType;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use LogicException;

class ContentAssignmentService
{
    public function assign(User $actor, User $recipient, string $contentType, int|string $contentId, mixed $dueAt = null): ContentAssignment
    {
        $this->assertCanAssign($actor);
        $this->assertEditorRecipient($recipient);
        ContentType::assertTarget($contentType, $contentId);

        return DB::transaction(function () use ($actor, $recipient, $contentType, $contentId, $dueAt): ContentAssignment {
            $existing = ContentAssignment::query()->where('content_type', $contentType)->where('content_id', $contentId)->where('assigned_to', $recipient->getKey())->where('status', 'active')->lockForUpdate()->exists();
            if ($existing) {
                throw new LogicException('This Editor already has an active assignment for the content.');
            }
            $assignment = new ContentAssignment(['content_type' => $contentType, 'content_id' => $contentId, 'assigned_to' => $recipient->getKey(), 'status' => 'active', 'due_at' => $dueAt]);
            $assignment->assigned_by = $actor->getKey();
            $assignment->assigned_at = now();
            ContentAssignment::throughService(fn () => $assignment->save());
            $this->log($actor, $contentType, $contentId, 'content_assignment.created', ['assignment_id' => $assignment->getKey(), 'assigned_to' => $recipient->getKey()]);

            return $assignment;
        });
    }

    public function cancel(User $actor, int|ContentAssignment $assignment): bool
    {
        $this->assertCanAssign($actor);

        return DB::transaction(function () use ($actor, $assignment): bool {
            $record = $assignment instanceof ContentAssignment ? ContentAssignment::query()->lockForUpdate()->findOrFail($assignment->getKey()) : ContentAssignment::query()->lockForUpdate()->findOrFail($assignment);
            if ($record->status !== 'active') {
                return false;
            }
            $record->status = 'cancelled';
            ContentAssignment::throughService(fn () => $record->save());
            $this->log($actor, $record->content_type, $record->content_id, 'content_assignment.cancelled', ['assignment_id' => $record->getKey(), 'assigned_to' => $record->assigned_to]);

            return true;
        });
    }

    public function assertEditorCanAccess(User $editor, string $contentType, int|string $contentId): void
    {
        if (! $editor->is_active || ! $editor->roles()->where('slug', 'editor')->exists()) {
            throw new AuthorizationException('An active Editor account is required.');
        }
        ContentType::assertTarget($contentType, $contentId);
        $hasAssignment = ContentAssignment::query()->where('content_type', $contentType)->where('content_id', $contentId)->where('assigned_to', $editor->getKey())->where('status', 'active')->exists();
        if (! $hasAssignment) {
            throw new AuthorizationException('This content is not assigned to the Editor.');
        }
    }

    private function assertCanAssign(User $actor): void
    {
        if (! $actor->is_active || ! $actor->roles()->whereIn('slug', ['administrator', 'super-admin'])->exists()) {
            throw new AuthorizationException('Only an active Administrator or Super Admin may manage content assignments.');
        }
    }

    private function assertEditorRecipient(User $recipient): void
    {
        if (! $recipient->is_active || ! $recipient->roles()->where('slug', 'editor')->exists()) {
            throw new LogicException('Tasks can only be assigned to an active Editor.');
        }
    }

    private function log(User $actor, string $type, int|string $targetId, string $action, array $metadata): void
    {
        $log = new ActivityLog(['action' => $action, 'subject_type' => $type, 'subject_id' => $targetId, 'metadata' => $metadata]);
        $log->actor_id = $actor->getKey();
        $log->save();
    }
}
