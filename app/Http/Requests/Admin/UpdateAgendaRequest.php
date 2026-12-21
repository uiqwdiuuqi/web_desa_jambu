<?php

namespace App\Http\Requests\Admin;

use App\Models\Agenda;
use App\Rules\ValidImageUpload;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateAgendaRequest extends FormRequest
{
    public function authorize(): bool
    {
        $agenda = $this->route('agenda');

        return $agenda instanceof Agenda && $this->user() !== null && $this->user()->can('update', $agenda);
    }

    public function rules(): array
    {
        return [
            'intent' => ['sometimes', 'required', Rule::in(['draft', 'review', 'publish'])],
            'title' => ['required', 'string', 'max:220'],
            'body' => ['required', 'string', 'min:10', 'max:50000'],
            'starts_at' => ['required', 'date'],
            'ends_at' => ['required', 'date', 'after:starts_at'],
            'location' => ['required', 'string', 'max:255'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'mimetypes:image/jpeg,image/png,image/webp', new ValidImageUpload, 'max:5120'],
            'image_alt_text' => ['nullable', 'string', 'max:255'],
            'image_caption' => ['nullable', 'string', 'max:2000'],
            'remove_image' => ['sometimes', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'title.required' => 'Judul agenda wajib diisi.',
            'body.required' => 'Deskripsi agenda wajib diisi.',
            'starts_at.required' => 'Waktu mulai wajib diisi.',
            'ends_at.required' => 'Waktu selesai wajib diisi.',
            'ends_at.after' => 'Waktu selesai harus setelah waktu mulai.',
            'location.required' => 'Lokasi kegiatan wajib diisi.',
            'image.max' => 'Gambar agenda maksimal 5 MB.',
        ];
    }
}
