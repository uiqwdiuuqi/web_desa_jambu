<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\Pivot;
use Illuminate\Support\Facades\DB;
use LogicException;

class UserRole extends Pivot
{
    private static bool $bootstrapInProgress = false;

    private static ?int $operationActorId = null;

    protected $table = 'user_roles';

    public $incrementing = false;

    protected $guarded = [];

    public static function asActor(User $actor, callable $operation): mixed
    {
        if (self::$operationActorId !== null) {
            throw new LogicException('Role assignment operations cannot be nested.');
        }
        self::$operationActorId = (int) $actor->getKey();
        try {
            return $operation();
        } finally {
            self::$operationActorId = null;
        }
    }

    public static function bootstrapFirstSuperAdmin(User $user, Role $role): void
    {
        DB::transaction(function () use ($user, $role): void {
            $lockedRole = Role::query()->whereKey($role->getKey())->lockForUpdate()->firstOrFail();
            $isActiveUser = $user->exists && DB::table('users')->where('id', $user->getKey())->where('is_active', true)->exists();
            if ($lockedRole->slug !== Role::SUPER_ADMIN || ! $isActiveUser || DB::table('user_roles')->where('role_id', $lockedRole->id)->exists()) {
                throw new LogicException('Only the first active Super Admin may be assigned through bootstrap.');
            }
            self::$bootstrapInProgress = true;
            try {
                $user->roles()->attach($lockedRole->id, ['assigned_by' => null]);
            } finally {
                self::$bootstrapInProgress = false;
            }
        });
    }

    protected static function booted(): void
    {
        static::creating(function (self $assignment): void {
            $role = Role::query()->find($assignment->role_id);
            if ($assignment->assigned_by === null) {
                $alreadyAssigned = $role && DB::table('user_roles')->where('role_id', $role->id)->exists();
                if (! self::$bootstrapInProgress || ! $role || $role->slug !== Role::SUPER_ADMIN || $alreadyAssigned) {
                    throw new LogicException('An unassigned actor is allowed only through the first Super Admin bootstrap.');
                }

                return;
            }
            if (self::$operationActorId === null || (int) $assignment->assigned_by !== self::$operationActorId) {
                throw new LogicException('Role changes must use RoleAssignmentService.');
            }
            $authorized = DB::table('user_roles')->join('roles', 'roles.id', '=', 'user_roles.role_id')->join('users', 'users.id', '=', 'user_roles.user_id')
                ->where('user_roles.user_id', $assignment->assigned_by)->where('roles.slug', Role::SUPER_ADMIN)->where('users.is_active', true)->exists();
            if (! $authorized) {
                throw new LogicException('Only an active Super Admin may assign roles.');
            }
        });
        static::created(function (self $assignment): void {
            $role = Role::query()->findOrFail($assignment->role_id);
            $user = User::query()->findOrFail($assignment->user_id);
            $log = new ActivityLog([
                'action' => $assignment->assigned_by === null ? 'user.role.bootstrapped' : 'user.role.assigned',
                'subject_type' => 'user',
                'subject_id' => $user->getKey(),
                'metadata' => ['role_slug' => $role->slug, 'assigned_by' => $assignment->assigned_by],
            ]);
            $log->actor_id = $assignment->assigned_by;
            $log->save();
        });
        static::deleting(function (self $assignment): void {
            if (self::$operationActorId === null) {
                throw new LogicException('Role changes must use RoleAssignmentService.');
            }
            $actorIsAuthorized = DB::table('user_roles')->join('roles', 'roles.id', '=', 'user_roles.role_id')->join('users', 'users.id', '=', 'user_roles.user_id')
                ->where('user_roles.user_id', self::$operationActorId)->where('roles.slug', Role::SUPER_ADMIN)->where('users.is_active', true)->exists();
            if (! $actorIsAuthorized) {
                throw new LogicException('Only an active Super Admin may revoke roles.');
            }
            $role = Role::query()->find($assignment->role_id);
            $userIsActive = DB::table('users')->where('id', $assignment->user_id)->where('is_active', true)->exists();
            if ($role?->slug === Role::SUPER_ADMIN && $userIsActive) {
                $activeCount = DB::table('user_roles')->join('users', 'users.id', '=', 'user_roles.user_id')->where('user_roles.role_id', $role->id)->where('users.is_active', true)->count();
                if ($activeCount <= 1) {
                    throw new LogicException('The last active Super Admin role cannot be removed.');
                }
            }
        });
        static::deleted(function (self $assignment): void {
            $role = Role::query()->findOrFail($assignment->role_id);
            $log = new ActivityLog([
                'action' => 'user.role.revoked',
                'subject_type' => 'user',
                'subject_id' => $assignment->user_id,
                'metadata' => ['role_slug' => $role->slug],
            ]);
            $log->actor_id = self::$operationActorId;
            $log->save();
        });
    }
}
