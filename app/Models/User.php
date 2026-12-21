<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\DB;
use LogicException;

#[Fillable(['name', 'email', 'password'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    protected function casts(): array
    {
        return ['email_verified_at' => 'datetime', 'password' => 'hashed', 'is_active' => 'boolean'];
    }

    protected static function booted(): void
    {
        static::saving(function (self $user): void {
            if (! $user->exists || ! $user->isDirty('is_active') || $user->is_active) {
                return;
            }
            $hasSuperAdminRole = DB::table('user_roles')->join('roles', 'roles.id', '=', 'user_roles.role_id')->where('user_roles.user_id', $user->id)->where('roles.slug', Role::SUPER_ADMIN)->exists();
            if (! $hasSuperAdminRole) {
                return;
            }
            $activeCount = DB::table('user_roles')->join('roles', 'roles.id', '=', 'user_roles.role_id')->join('users', 'users.id', '=', 'user_roles.user_id')
                ->where('roles.slug', Role::SUPER_ADMIN)->where('users.is_active', true)->count();
            if ($activeCount <= 1) {
                throw new LogicException('The last active Super Admin account cannot be deactivated.');
            }
        });
    }

    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(Role::class, 'user_roles')->using(UserRole::class)->withPivot('assigned_by')->withTimestamps();
    }

    public function authoredNews(): HasMany
    {
        return $this->hasMany(News::class, 'author_id');
    }

    public function reviewedNews(): HasMany
    {
        return $this->hasMany(News::class, 'reviewer_id');
    }

    public function authoredAnnouncements(): HasMany
    {
        return $this->hasMany(Announcement::class, 'author_id');
    }

    public function reviewedAnnouncements(): HasMany
    {
        return $this->hasMany(Announcement::class, 'reviewer_id');
    }

    public function authoredAgendas(): HasMany
    {
        return $this->hasMany(Agenda::class, 'author_id');
    }

    public function reviewedAgendas(): HasMany
    {
        return $this->hasMany(Agenda::class, 'reviewer_id');
    }

    public function managedGalleries(): HasMany
    {
        return $this->hasMany(Gallery::class, 'manager_id');
    }

    public function authoredServices(): HasMany
    {
        return $this->hasMany(Service::class, 'author_id');
    }

    public function reviewedServices(): HasMany
    {
        return $this->hasMany(Service::class, 'reviewer_id');
    }

    public function verifiedServices(): HasMany
    {
        return $this->hasMany(Service::class, 'verified_by');
    }

    public function authoredPotentials(): HasMany
    {
        return $this->hasMany(VillagePotential::class, 'author_id');
    }

    public function reviewedPotentials(): HasMany
    {
        return $this->hasMany(VillagePotential::class, 'reviewer_id');
    }

    public function authoredUmkms(): HasMany
    {
        return $this->hasMany(Umkm::class, 'author_id');
    }

    public function reviewedUmkms(): HasMany
    {
        return $this->hasMany(Umkm::class, 'reviewer_id');
    }

    public function authoredPages(): HasMany
    {
        return $this->hasMany(Page::class, 'author_id');
    }

    public function reviewedPages(): HasMany
    {
        return $this->hasMany(Page::class, 'reviewer_id');
    }

    public function uploadedMedia(): HasMany
    {
        return $this->hasMany(Media::class, 'uploader_id');
    }

    public function updatedProfiles(): HasMany
    {
        return $this->hasMany(VillageProfile::class, 'updated_by');
    }

    public function verifiedProfiles(): HasMany
    {
        return $this->hasMany(VillageProfile::class, 'verified_by');
    }

    public function updatedOfficials(): HasMany
    {
        return $this->hasMany(VillageOfficial::class, 'updated_by');
    }

    public function updatedSettings(): HasMany
    {
        return $this->hasMany(Setting::class, 'updated_by');
    }

    public function updatedHomepageSections(): HasMany
    {
        return $this->hasMany(HomepageSection::class, 'updated_by');
    }

    public function verifiedStatistics(): HasMany
    {
        return $this->hasMany(VillageStatistic::class, 'verified_by');
    }

    public function activityLogs(): HasMany
    {
        return $this->hasMany(ActivityLog::class, 'actor_id');
    }

    public function createdRevisions(): HasMany
    {
        return $this->hasMany(ContentRevision::class, 'created_by');
    }

    public function publishedRevisions(): HasMany
    {
        return $this->hasMany(ContentRevision::class, 'published_by');
    }

    public function assignedContent(): HasMany
    {
        return $this->hasMany(ContentAssignment::class, 'assigned_to');
    }

    public function assignedByMe(): HasMany
    {
        return $this->hasMany(ContentAssignment::class, 'assigned_by');
    }
}
