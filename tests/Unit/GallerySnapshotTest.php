<?php

namespace Tests\Unit;

use App\Support\GallerySnapshot;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

class GallerySnapshotTest extends TestCase
{
    public function test_snapshot_orders_photos_and_preserves_descriptions(): void
    {
        $snapshot = GallerySnapshot::make('Galeri uji', 'Deskripsi uji', [
            ['media_id' => 7, 'caption' => 'Foto kedua', 'alt_text' => 'Pemandangan', 'sort_order' => 8],
            ['media_id' => 3, 'caption' => 'Foto pertama', 'sort_order' => 2],
        ], 4);

        self::assertSame('Galeri uji', $snapshot['title']);
        self::assertSame('Deskripsi uji', $snapshot['description']);
        self::assertSame(4, $snapshot['sort_order']);
        self::assertSame([3, 7], array_column($snapshot['items'], 'media_id'));
        self::assertSame([0, 1], array_column($snapshot['items'], 'sort_order'));
        self::assertSame('Pemandangan', $snapshot['items'][1]['alt_text']);
        self::assertNull($snapshot['items'][0]['alt_text']);
    }

    public function test_snapshot_rejects_duplicate_media_in_one_gallery(): void
    {
        $this->expectException(InvalidArgumentException::class);

        GallerySnapshot::make(null, null, [
            ['media_id' => 2],
            ['media_id' => 2],
        ]);
    }

    public function test_snapshot_accepts_an_empty_draft(): void
    {
        self::assertSame([], GallerySnapshot::make(null, null, [])['items']);
    }
}
