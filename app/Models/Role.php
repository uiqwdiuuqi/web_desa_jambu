<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use InvalidArgumentException;

class Role extends Model
{
    public const SUPER_ADMIN = 'super-admin';

    public const ADMINISTRATOR = 'administrator';

    public const EDITOR = 'editor';

    public const SLUGS = [self::SUPER_ADMIN, self::ADMINISTRATOR, self::EDITOR];

    protected $fillable = ['slug', 'name'];

    protected static function booted(): void
    {
        static::saving(function (self $role): void {
            if (! in_array($role->slug, self::SLUGS, true)) {
                throw new InvalidArgumentException('Only the three fixed system roles are allowed.');
            }
        });
    }

    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'user_roles')->using(UserRole::class)->withPivot('assigned_by')->withTimestamps();
    }
}
