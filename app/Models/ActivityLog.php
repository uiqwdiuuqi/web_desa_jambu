<?php

namespace App\Models;

use App\Support\ActivitySubjectType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use InvalidArgumentException;

class ActivityLog extends Model
{
    public $timestamps = false;

    protected $fillable = ['action', 'subject_type', 'subject_id', 'metadata'];

    protected function casts(): array
    {
        return ['metadata' => 'array', 'created_at' => 'datetime'];
    }

    protected static function booted(): void
    {
        static::saving(function (self $log): void {
            if ($log->actor_id === null && $log->action !== 'user.role.bootstrapped' && ! str_starts_with((string) $log->action, 'system.')) {
                throw new InvalidArgumentException('An activity log without an actor is allowed only for bootstrap or system actions.');
            }
            if ($log->subject_type !== null || $log->subject_id !== null) {
                if ($log->subject_type === null || $log->subject_id === null) {
                    throw new InvalidArgumentException('Activity subject type and id must be provided together.');
                }
                ActivitySubjectType::assertTarget((string) $log->subject_type, (int) $log->subject_id);
            }
            self::assertSafeMetadata($log->metadata ?? []);
        });
    }

    private static function assertSafeMetadata(array $metadata): void
    {
        foreach ($metadata as $key => $value) {
            if (preg_match('/password|token|cookie|secret|authorization/i', (string) $key)) {
                throw new InvalidArgumentException('Sensitive fields cannot be written to activity log metadata.');
            }
            if (is_array($value)) {
                self::assertSafeMetadata($value);
            }
        }
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }
}
