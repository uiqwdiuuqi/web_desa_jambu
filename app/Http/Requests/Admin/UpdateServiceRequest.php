<?php

namespace App\Http\Requests\Admin;

use App\Models\Service;
use App\Rules\ValidPdfUpload;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateServiceRequest extends FormRequest
{
    public function authorize(): bool
    {
        $service = $this->route('service');

        return $service instanceof Service && ($this->user()?->can('update', $service) ?? false);
    }

    public function rules(): array
    {
        return [
            'intent' => ['sometimes', 'required', Rule::in(['draft', 'review', 'publish'])],
            'title' => ['required', 'string', 'max:220'],
            'summary' => ['nullable', 'string', 'max:500'],
            'description' => ['nullable', 'string', 'max:20000'],
            'requirements' => ['nullable', 'string', 'max:20000'],
            'procedure' => ['nullable', 'string', 'max:20000'],
            'official_time' => ['nullable', 'string', 'max:160'],
            'official_fee' => ['nullable', 'string', 'max:160'],
            'location' => ['nullable', 'string', 'max:500'],
            'source' => ['nullable', 'string', 'max:500'],
            'document_file' => ['nullable', 'file', 'mimes:pdf', 'mimetypes:application/pdf', 'max:10240', new ValidPdfUpload],
            'document_label' => ['required_with:document_file', 'nullable', 'string', 'max:180'],
            'document_description' => ['nullable', 'string', 'max:1000'],
            'documents' => ['nullable', 'array', 'max:5'],
            'documents.*' => ['required', 'array:file,label,description'],
            'documents.*.file' => ['required', 'file', 'mimes:pdf', 'mimetypes:application/pdf', 'max:10240', new ValidPdfUpload],
            'documents.*.label' => ['required', 'string', 'max:180'],
            'documents.*.description' => ['nullable', 'string', 'max:1000'],
            'remove_documents' => ['nullable', 'array', 'max:5'],
            'remove_documents.*' => ['required', 'integer', 'distinct', 'exists:media,id'],
        ];
    }
}
