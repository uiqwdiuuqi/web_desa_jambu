<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Http\UploadedFile;

class ValidImageUpload implements ValidationRule
{
    private const MIME_TYPES = ['image/jpeg', 'image/png', 'image/webp'];

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! $value instanceof UploadedFile || ! $value->isValid()) {
            return;
        }

        $image = @getimagesize($value->getRealPath());
        $fileMime = $value->getMimeType();

        if (
            ! is_array($image)
            || ! in_array($image['mime'] ?? null, self::MIME_TYPES, true)
            || $fileMime !== ($image['mime'] ?? null)
        ) {
            $fail('Berkas harus berisi gambar JPEG, PNG, atau WebP yang valid.');
        }
    }
}
