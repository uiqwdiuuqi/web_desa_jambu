<?php

namespace App\Models;

use App\Enums\PublicationStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class VillageOfficial extends Model
{
    protected $fillable = ['name', 'title', 'unit', 'term_started_at', 'term_ended_at', 'source', 'sort_order'];

    protected function casts(): array
    {
        return ['status' => PublicationStatus::class, 'term_started_at' => 'date', 'term_ended_at' => 'date', 'sort_order' => 'integer'];
    }

    public function profile(): BelongsTo
    {
        return $this->belongsTo(VillageProfile::class, 'village_profile_id');
    }

    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function photo(): BelongsTo
    {
        return $this->belongsTo(Media::class, 'photo_media_id');
    }
}
