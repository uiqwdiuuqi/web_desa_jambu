<?php

namespace App\Enums;

enum PublicationStatus: string
{
    case Draft = 'draft';
    case PendingReview = 'pending_review';
    case RevisionRequired = 'revision_required';
    case Published = 'published';
    case Archived = 'archived';

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
