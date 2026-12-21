<?php

namespace App\Http\Requests\Admin;

use App\Models\Announcement;
use App\Rules\ValidImageUpload;
use App\Rules\ValidPdfUpload;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateAnnouncementRequest extends FormRequest
{
    public function authorize(): bool
    {
        $announcement = $this->route('announcement');

        return $announcement instanceof Announcement && $this->user() !== null && $this->user()->can('update', $announcement);
    }

    public function rules(): array
    {
        $announcement = $this->route('announcement');

        return [
            'intent' => ['sometimes', 'required', Rule::in(['draft', 'review', 'publish'])],
            'title' => ['required', 'string', 'max:220'],
            'slug' => ['required', 'string', 'max:240', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/', Rule::unique('announcements', 'slug')->ignore($announcement?->getKey())],
            'summary' => ['required', 'string', 'max:500'],
            'body' => ['required', 'string', 'min:10', 'max:50000'],
            'priority' => ['nullable', 'integer', 'between:0,9'],
            'valid_from' => ['nullable', 'date'],
            'valid_until' => ['nullable', 'date', 'after_or_equal:valid_from'],
            'cover_image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'mimetypes:image/jpeg,image/png,image/webp', new ValidImageUpload, 'max:5120'],
            'cover_alt_text' => ['nullable', 'string', 'max:255'],
            'cover_caption' => ['nullable', 'string', 'max:2000'],
            'remove_cover' => ['sometimes', 'boolean'],
            'attachments' => ['nullable', 'array', 'max:5'],
            'attachments.*' => ['array:file,label'],
            'attachments.*.file' => ['required', 'file', 'mimes:pdf', 'mimetypes:application/pdf', 'max:10240', new ValidPdfUpload],
            'attachments.*.label' => ['required', 'string', 'max:180'],
            'remove_assets' => ['nullable', 'array', 'max:5'],
            'remove_assets.*' => ['integer', 'distinct', 'exists:announcement_revision_media,id'],
        ];
    }

    public function messages(): array
    {
        return [
            'title.required' => 'Judul pengumuman wajib diisi.',
            'slug.required' => 'Alamat pengumuman wajib diisi.',
            'slug.unique' => 'Alamat pengumuman sudah digunakan. Pilih alamat lain.',
            'summary.required' => 'Ringkasan pengumuman wajib diisi.',
            'summary.max' => 'Ringkasan maksimal 500 karakter.',
            'body.required' => 'Isi pengumuman wajib diisi.',
            'cover_image.max' => 'Gambar utama maksimal 5 MB.',
            'attachments.*.file.max' => 'Setiap lampiran PDF maksimal 10 MB.',
            'attachments.max' => 'Maksimal lima lampiran untuk satu pengumuman.',
            'attachments.*.label.required' => 'Judul setiap lampiran PDF wajib diisi.',
            'attachments.*.file.mimes' => 'Lampiran hanya menerima dokumen PDF.',
        ];
    }
}
