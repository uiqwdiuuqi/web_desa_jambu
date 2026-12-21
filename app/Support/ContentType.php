<?php

namespace App\Support;

use App\Models\Agenda;
use App\Models\Announcement;
use App\Models\Gallery;
use App\Models\HomepageSection;
use App\Models\News;
use App\Models\Page;
use App\Models\Service;
use App\Models\Umkm;
use App\Models\VillageOfficial;
use App\Models\VillagePotential;
use App\Models\VillageProfile;
use App\Models\VillageStatistic;
use InvalidArgumentException;

class ContentType
{
    /** Fixed aliases for the only content models allowed in polymorphic workflow rows. */
    public const MODELS = [
        'agenda' => Agenda::class, 'announcement' => Announcement::class, 'gallery' => Gallery::class,
        'homepage_section' => HomepageSection::class, 'news' => News::class, 'page' => Page::class,
        'service' => Service::class, 'umkm' => Umkm::class, 'village_official' => VillageOfficial::class,
        'village_potential' => VillagePotential::class, 'village_profile' => VillageProfile::class,
        'village_statistic' => VillageStatistic::class,
    ];

    public static function exists(string $type, int|string $id): bool
    {
        $model = self::MODELS[$type] ?? null;

        return $model !== null && $model::query()->whereKey($id)->exists();
    }

    public static function assertTarget(string $type, int|string $id): void
    {
        if (! self::exists($type, $id)) {
            throw new InvalidArgumentException('The workflow target is not in the allowed content list or does not exist.');
        }
    }
}
