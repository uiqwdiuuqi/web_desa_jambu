<?php

namespace App\Http\Requests\Admin;

use App\Models\News;
use App\Models\Role;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateNewsRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        return $user !== null
            && $user->is_active
            && $user->roles()->whereIn('slug', Role::SLUGS)->exists();
    }

    public function rules(): array
    {
        $news = $this->route('news');
        $newsId = $news instanceof News ? $news->getKey() : $news;

        return [
            'title' => ['required', 'string', 'max:220'],
            'slug' => [
                'required',
                'string',
                'alpha_dash',
                'max:240',
                Rule::unique('news', 'slug')->ignore($newsId),
            ],
            'body' => ['required', 'string'],
            'category_id' => ['nullable', 'integer', Rule::exists('categories', 'id')],
            'cover_image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'cover_alt_text' => ['nullable', 'string', 'max:255'],
            'cover_caption' => ['nullable', 'string', 'max:2000'],
        ];
    }
}