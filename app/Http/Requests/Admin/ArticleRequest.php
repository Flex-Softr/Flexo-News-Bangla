<?php

namespace App\Http\Requests\Admin;

use App\Enums\ArticleStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Validation shared by "create article" and "edit article". */
class ArticleRequest extends FormRequest
{
    public function authorize(): bool
    {
        // Real permission checks happen in the controller through ArticlePolicy.
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'category_id' => ['required', 'integer', Rule::exists('categories', 'id')],
            'extra_categories' => ['nullable', 'array', 'max:20'],
            'extra_categories.*' => ['integer', Rule::exists('categories', 'id')],
            'location_ids' => [Rule::requiredIf(fn () => setting('locations_required') && \App\Models\Location::query()->exists()), 'nullable', 'array', 'max:20'],
            'location_ids.*' => ['integer', Rule::exists('locations', 'id')],
            'excerpt' => ['nullable', 'string', 'max:400'],
            'body' => ['required', 'string', 'min:20'],
            'image_media' => ['nullable', 'integer', 'exists:media,id'],
            'image' => [
                'nullable', 'file', 'image', 'mimes:jpg,jpeg,png,webp',
                'max:'.config('portal.images.max_upload_kb'),
            ],
            'image_caption' => ['nullable', 'string', 'max:255'],
            'remove_image' => ['nullable', 'boolean'],
            'status' => ['required', Rule::enum(ArticleStatus::class)],
            'published_at' => ['nullable', 'date'],
            'is_featured' => ['nullable', 'boolean'],
            'is_breaking' => ['nullable', 'boolean'],
            'reporter_id' => ['nullable', 'integer', Rule::exists('reporters', 'id')],
            'tags' => ['nullable', 'string', 'max:300'],
            'send_push' => ['nullable', 'boolean'],
        ];
    }

    public function attributes(): array
    {
        return [
            'title' => 'শিরোনাম',
            'category_id' => 'প্রধান বিভাগ',
            'extra_categories' => 'অতিরিক্ত বিভাগ',
            'location_ids' => 'লোকেশন',
            'excerpt' => 'সারসংক্ষেপ',
            'body' => 'সংবাদের বিস্তারিত',
            'image' => 'ছবি',
            'image_caption' => 'ছবির ক্যাপশন',
            'status' => 'স্ট্যাটাস',
            'published_at' => 'প্রকাশের সময়',
            'reporter_id' => 'প্রতিনিধি',
            'tags' => 'ট্যাগ',
        ];
    }
}
