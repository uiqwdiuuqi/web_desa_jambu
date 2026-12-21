<?php

namespace App\Support;

use App\Models\Media;
use App\Models\Role;
use App\Models\Setting;
use App\Models\User;
use InvalidArgumentException;

class ActivitySubjectType
{
    private const MODELS = ['media' => Media::class, 'role' => Role::class, 'setting' => Setting::class, 'user' => User::class] + ContentType::MODELS;

    public static function exists(string $type, int|string $id): bool
    {
        $model = self::MODELS[$type] ?? null;

        return $model !== null && $model::query()->whereKey($id)->exists();
    }

    public static function assertTarget(string $type, int|string $id): void
    {
        if (! self::exists($type, $id)) {
            throw new InvalidArgumentException('The activity subject is not in the allowed list or does not exist.');
        }
    }
}
