<?php

namespace App\Models;

use App\Support\ContentType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

class ContentAssignment extends Model
{
    private static bool $serviceOperation = false;

    protected $fillable = ['content_type', 'content_id', 'assigned_to', 'status', 'due_at'];

    protected function casts(): array
    {
        return ['content_id' => 'integer', 'assigned_at' => 'datetime', 'due_at' => 'datetime'];
    }

    public static function throughService(callable $operation): mixed
    {
        if (self::$serviceOperation) {
            throw new LogicException('Content assignment operations cannot be nested.');
        }
        self::$serviceOperation = true;
        try {
            return $operation();
        } finally {
            self::$serviceOperation = false;
        }
    }

    protected static function booted(): void
    {
        static::saving(function (self $assignment): void {
            if (! self::$serviceOperation) {
                throw new LogicException('Content assignments must use ContentAssignmentService.');
            }
            ContentType::assertTarget((string) $assignment->content_type, (int) $assignment->content_id);
            if (! $assignment->exists) {
                $recipient = User::query()->find($assignment->assigned_to);
                $assigner = User::query()->find($assignment->assigned_by);
                $recipientIsEditor = $recipient && $recipient->is_active && $recipient->roles()->where('slug', Role::EDITOR)->exists();
                $assignerCanAssign = $assigner && $assigner->is_active && $assigner->roles()->whereIn('slug', [Role::ADMINISTRATOR, Role::SUPER_ADMIN])->exists();
                if (! $recipientIsEditor) {
                    throw new LogicException('Content tasks can only be assigned to an active Editor.');
                }
                if (! $assignerCanAssign) {
                    throw new LogicException('Only an active Administrator or Super Admin may assign content tasks.');
                }
                if ($assignment->status !== 'active' || $assignment->assigned_at === null) {
                    throw new LogicException('A new content assignment must start active and include assigned_at.');
                }
            } elseif ($assignment->isDirty(['content_type', 'content_id', 'assigned_by', 'assigned_to', 'assigned_at'])) {
                throw new LogicException('Content assignment ownership and target are immutable.');
            } elseif ($assignment->isDirty('status') && ! in_array($assignment->status, ['active', 'completed', 'cancelled'], true)) {
                throw new LogicException('Invalid content assignment status.');
            }
        });
        static::deleting(function (): void {
            throw new LogicException('Content assignments are historical records and cannot be deleted.');
        });
    }

    public function assigner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_by');
    }

    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }
}
