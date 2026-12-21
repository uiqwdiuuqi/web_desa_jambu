<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Http\UploadedFile;

class ValidPdfUpload implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! $value instanceof UploadedFile || ! $value->isValid()) {
            return;
        }

        $mimeType = $value->getMimeType();
        $contents = file_get_contents($value->getRealPath());

        if (
            $mimeType !== 'application/pdf'
            || ! is_string($contents)
            || ! str_starts_with($contents, '%PDF-')
            || ! str_contains(substr($contents, -2048), '%%EOF')
        ) {
            $fail('Berkas harus berupa dokumen PDF yang valid.');
        }
    }
}
