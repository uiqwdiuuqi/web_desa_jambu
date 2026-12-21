<?php

namespace App\Support;

use InvalidArgumentException;

final class GallerySnapshot
{
    /**
     * @param  iterable<array{media_id: int, caption?: ?string, alt_text?: ?string, sort_order?: int}>  $items
     * @return array{title: ?string, description: ?string, sort_order: int, items: list<array{media_id: int, caption: ?string, alt_text: ?string, sort_order: int}>}
     */
    public static function make(?string $title, ?string $description, iterable $items, int $sortOrder = 0): array
    {
        $ordered = [];
        $seen = [];

        foreach ($items as $item) {
            $mediaId = $item['media_id'];
            if ($mediaId < 1 || isset($seen[$mediaId])) {
                throw new InvalidArgumentException('Setiap foto harus memiliki ID media yang unik.');
            }

            $seen[$mediaId] = true;
            $ordered[] = [
                'media_id' => $mediaId,
                'caption' => $item['caption'] ?? null,
                'alt_text' => $item['alt_text'] ?? null,
                'sort_order' => $item['sort_order'] ?? count($ordered),
            ];
        }

        usort($ordered, fn (array $first, array $second): int => $first['sort_order'] <=> $second['sort_order']);

        foreach ($ordered as $position => &$item) {
            $item['sort_order'] = $position;
        }
        unset($item);

        return [
            'title' => $title,
            'description' => $description,
            'sort_order' => $sortOrder,
            'items' => $ordered,
        ];
    }
}
