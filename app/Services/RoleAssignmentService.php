<?php

namespace App\Services;

use App\Models\Role;
use App\Models\User;
use App\Models\UserRole;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use LogicException;

class RoleAssignmentService
{
    public function assign(User $actor, User $target, Role $role): void
    {
        if (! in_array($role->slug, Role::SLUGS, true)) {
            throw new LogicException('Only fixed system roles may be assigned.');
        }

        DB::transaction(function () use ($actor, $target, $role): void {
            $lockedRole = Role::query()->whereKey($role->getKey())->lockForUpdate()->firstOrFail();
            $this->assertSuperAdmin($actor);
            $lockedTarget = User::query()->lockForUpdate()->findOrFail($target->getKey());

            if (! $lockedTarget->is_active) {
                throw new LogicException('Roles cannot be assigned to an inactive account.');
            }

            UserRole::asActor($actor, fn () => $lockedTarget->roles()->syncWithoutDetaching([
                $lockedRole->getKey() => ['assigned_by' => $actor->getKey()],
            ]));
        });
    }

    public function revoke(User $actor, User $target, Role $role): void
    {
        DB::transaction(function () use ($actor, $target, $role): void {
            $lockedRole = Role::query()->whereKey($role->getKey())->lockForUpdate()->firstOrFail();
            $this->assertSuperAdmin($actor);
            $lockedTarget = User::query()->lockForUpdate()->findOrFail($target->getKey());

            if (! $lockedTarget->roles()->whereKey($lockedRole->getKey())->exists()) {
                return;
            }

            UserRole::asActor($actor, fn () => $lockedTarget->roles()->detach($lockedRole->getKey()));
        });
    }

    private function assertSuperAdmin(User $actor): void
    {
        $authorized = User::query()
            ->whereKey($actor->getKey())
            ->where('is_active', true)
            ->whereHas('roles', fn ($query) => $query->where('slug', Role::SUPER_ADMIN))
            ->exists();

        if (! $authorized) {
            throw new AuthorizationException('Only an active Super Admin may manage roles.');
        }
    }
}
