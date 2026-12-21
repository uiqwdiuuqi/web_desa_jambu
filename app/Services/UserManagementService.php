<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use LogicException;

class UserManagementService
{
    public function __construct(
        private readonly RoleAssignmentService $roleAssignmentService,
    ) {}

    public function create(User $actor, array $attributes, array $roleSlugs): User
    {
        $roles = $this->resolveRoles($roleSlugs);

        return DB::transaction(function () use ($actor, $attributes, $roles): User {
            $this->assertSuperAdmin($actor);

            $user = new User([
                'name' => $attributes['name'],
                'email' => $attributes['email'],
                'password' => $attributes['password'],
            ]);

            // is_active tidak termasuk fillable, jadi tetapkan langsung.
            $user->is_active = true;
            $user->save();

            foreach ($roles as $role) {
                $this->roleAssignmentService->assign($actor, $user, $role);
            }

            $this->log($actor, $user, 'user.created', [
                'role_slugs' => $roles->keys()->values()->all(),
            ]);

            return $user->refresh();
        });
    }

    public function update(
        User $actor,
        User $target,
        array $attributes,
        array $roleSlugs,
    ): User {
        $roles = $this->resolveRoles($roleSlugs);

        return DB::transaction(function () use ($actor, $target, $attributes, $roles): User {
            $this->assertSuperAdmin($actor);

            Role::query()->where('slug', Role::SUPER_ADMIN)->lockForUpdate()->firstOrFail();
            $this->assertSuperAdmin($actor);

            $target = User::query()
                ->lockForUpdate()
                ->findOrFail($target->getKey());

            $profileFields = [];

            foreach (['name', 'email'] as $field) {
                if (array_key_exists($field, $attributes) && $target->{$field} !== $attributes[$field]) {
                    $target->{$field} = $attributes[$field];
                    $profileFields[] = $field;
                }
            }

            $passwordChanged = isset($attributes['password'])
                && $attributes['password'] !== '';

            if ($passwordChanged) {
                $target->password = $attributes['password'];
            }

            if ($profileFields !== [] || $passwordChanged) {
                $target->save();

                $this->log($actor, $target, 'user.updated', [
                    'profile_fields' => $profileFields,
                    'password_changed' => $passwordChanged,
                ]);
            }

            $currentRoles = $target->roles()->get()->keyBy('slug');

            foreach ($roles as $slug => $role) {
                if (! $currentRoles->has($slug)) {
                    $this->roleAssignmentService->assign($actor, $target, $role);
                }
            }

            foreach ($currentRoles as $slug => $role) {
                if (! $roles->has($slug)) {
                    $this->roleAssignmentService->revoke($actor, $target, $role);
                }
            }

            return $target->refresh();
        });
    }

    public function setActive(User $actor, User $target, bool $active): User
    {
        return DB::transaction(function () use ($actor, $target, $active): User {
            $this->assertSuperAdmin($actor);

            Role::query()->where('slug', Role::SUPER_ADMIN)->lockForUpdate()->firstOrFail();
            $this->assertSuperAdmin($actor);

            $target = User::query()
                ->lockForUpdate()
                ->findOrFail($target->getKey());

            if ($actor->is($target) && ! $active) {
                throw new LogicException('A Super Admin cannot deactivate their own account.');
            }

            if ((bool) $target->is_active === $active) {
                return $target;
            }

            $target->is_active = $active;
            $target->save();

            if (! $active && config('session.driver') === 'database') {
                DB::table(config('session.table', 'sessions'))
                    ->where('user_id', $target->getKey())
                    ->delete();
            }

            $this->log(
                $actor,
                $target,
                $active ? 'user.activated' : 'user.deactivated',
                ['is_active' => $active],
            );

            return $target->refresh();
        });
    }

    private function resolveRoles(array $roleSlugs)
    {
        $roleSlugs = array_values(array_unique($roleSlugs));

        if ($roleSlugs === [] || array_diff($roleSlugs, Role::SLUGS) !== []) {
            throw new LogicException('At least one valid system role must be provided.');
        }

        $roles = Role::query()
            ->whereIn('slug', $roleSlugs)
            ->get()
            ->keyBy('slug');

        if ($roles->count() !== count($roleSlugs)) {
            throw new LogicException('One or more requested system roles do not exist.');
        }

        return $roles;
    }

    private function assertSuperAdmin(User $actor): void
    {
        $isAuthorized = User::query()
            ->whereKey($actor->getKey())
            ->where('is_active', true)
            ->whereHas('roles', fn ($query) => $query->where('slug', Role::SUPER_ADMIN))
            ->exists();

        if (! $isAuthorized) {
            throw new LogicException('Only an active Super Admin may manage user accounts.');
        }
    }

    private function log(User $actor, User $target, string $action, array $metadata): void
    {
        $log = new ActivityLog([
            'action' => $action,
            'subject_type' => 'user',
            'subject_id' => $target->getKey(),
            'metadata' => $metadata,
        ]);

        $log->actor_id = $actor->getKey();
        $log->save();
    }
}
