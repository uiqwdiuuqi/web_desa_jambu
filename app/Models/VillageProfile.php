<?php

namespace App\Models;

use App\Enums\PublicationStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class VillageProfile extends Model
{
    protected $fillable = ['village_name', 'history', 'vision', 'mission', 'geography', 'demography', 'source'];

    protected function casts(): array
    {
        return ['status' => PublicationStatus::class, 'verified_at' => 'datetime'];
    }

    public function officials(): HasMany
    {
        return $this->hasMany(VillageOfficial::class);
    }

    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function verifiedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    public function coverMedia(): BelongsTo
    {
        return $this->belongsTo(Media::class, 'cover_media_id');
    }
}
