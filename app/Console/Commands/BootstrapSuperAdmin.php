<?php

namespace App\Console\Commands;

use App\Models\Role;
use App\Models\User;
use App\Models\UserRole;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;
use LogicException;

class BootstrapSuperAdmin extends Command
{
    protected $signature = 'app:bootstrap-super-admin';

    protected $description = 'Create the first Super Admin through an interactive, one-time bootstrap.';

    public function handle(): int
    {
        $role = Role::query()->where('slug', Role::SUPER_ADMIN)->first();
        if (! $role) {
            $this->error('Roles are missing. Run php artisan db:seed first.');

            return self::FAILURE;
        }
        if (DB::table('user_roles')->where('role_id', $role->id)->exists()) {
            $this->error('A Super Admin role is already assigned.');

            return self::FAILURE;
        }
        $name = trim((string) $this->ask('Name'));
        $email = strtolower(trim((string) $this->ask('Email')));
        $password = (string) $this->secret('Password (minimum 12 characters)');
        $confirmation = (string) $this->secret('Confirm password');
        $validator = Validator::make(['name' => $name, 'email' => $email, 'password' => $password, 'password_confirmation' => $confirmation], [
            'name' => ['required', 'string', 'max:255'], 'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'confirmed', Password::min(12)],
        ]);
        if ($validator->fails()) {
            $this->error($validator->errors()->first());

            return self::FAILURE;
        }
        try {
            DB::transaction(function () use ($role, $name, $email, $password): void {
                $lockedRole = Role::query()->whereKey($role->id)->lockForUpdate()->firstOrFail();
                if (DB::table('user_roles')->where('role_id', $lockedRole->id)->exists()) {
                    throw new LogicException('A Super Admin role was assigned while bootstrap was running.');
                }
                $user = User::query()->create(['name' => $name, 'email' => $email, 'password' => Hash::make($password)]);
                UserRole::bootstrapFirstSuperAdmin($user, $lockedRole);
            });
        } catch (\Throwable $exception) {
            $this->error($exception instanceof LogicException ? $exception->getMessage() : 'Super Admin bootstrap failed. No account was created.');

            return self::FAILURE;
        }
        $this->info('The first Super Admin account was created.');

        return self::SUCCESS;
    }
}
