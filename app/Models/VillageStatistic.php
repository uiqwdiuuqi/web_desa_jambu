<?php

namespace App\Models;

use App\Enums\PublicationStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use InvalidArgumentException;

class VillageStatistic extends Model
{
    protected $fillable = ['label', 'value', 'unit', 'source', 'as_of_date'];

    protected function casts(): array
    {
        return ['status' => PublicationStatus::class, 'value' => 'decimal:2', 'as_of_date' => 'date', 'verified_at' => 'datetime'];
    }

    protected static function booted(): void
    {
        static::saving(function (self $statistic): void {
            if ($statistic->status === PublicationStatus::Published && (is_null($statistic->value) || trim((string) $statistic->source) === '' || ! $statistic->as_of_date || ! $statistic->verified_at || ! $statistic->verified_by)) {
                throw new InvalidArgumentException('A published village statistic needs a value, source, as-of date, verification time, and verifier.');
            }
        });
    }

    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }
}
