<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Media extends Model
{
    protected $fillable = ['disk', 'path', 'original_name_safe', 'mime_type', 'size_bytes', 'alt_text', 'caption', 'source', 'rights_note'];

    protected function casts(): array
    {
        return ['size_bytes' => 'integer'];
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploader_id');
    }

    public function scopeApprovedPublic(Builder $query): Builder
    {
        return $query->where('status', 'approved')->where('visibility', 'public');
    }

    public function newsCovers(): HasMany
    {
        return $this->hasMany(News::class, 'cover_media_id');
    }

    public function agendas(): HasMany
    {
        return $this->hasMany(Agenda::class);
    }

    public function villageProfiles(): HasMany
    {
        return $this->hasMany(VillageProfile::class, 'cover_media_id');
    }

    public function villageOfficials(): HasMany
    {
        return $this->hasMany(VillageOfficial::class, 'photo_media_id');
    }

    public function galleryItems(): HasMany
    {
        return $this->hasMany(GalleryItem::class);
    }

    public function serviceDocuments(): HasMany
    {
        return $this->hasMany(ServiceDocument::class);
    }

    public function potentials(): HasMany
    {
        return $this->hasMany(VillagePotential::class);
    }

    public function umkms(): HasMany
    {
        return $this->hasMany(Umkm::class);
    }

    public function settings(): HasMany
    {
        return $this->hasMany(Setting::class);
    }

    public function announcementRevisionMedia(): HasMany
    {
        return $this->hasMany(AnnouncementRevisionMedia::class);
    }

    public function homepageRevisionMedia(): HasMany
    {
        return $this->hasMany(HomepageRevisionMedia::class);
    }
}
