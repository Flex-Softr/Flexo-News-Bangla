<?php

namespace App\Http\Requests\Admin;

use App\Support\VideoUrl;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class VideoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('manage-videos') ?? false;
    }

    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:200'],
            'video_url' => ['required', 'url', 'max:500'],
            'thumbnail_media' => ['nullable', 'integer', 'exists:media,id'],
            'thumbnail' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:'.config('portal.images.max_upload_kb')],
            'description' => ['nullable', 'string', 'max:2000'],
            'is_published' => ['nullable', 'boolean'],
            'show_on_home' => ['nullable', 'boolean'],
            'published_at' => ['nullable', 'date'],
        ];
    }

    public function after(): array
    {
        return [function (Validator $validator) {
            $parsed = VideoUrl::parse((string) $this->input('video_url'));

            if (! $parsed) {
                $validator->errors()->add('video_url', 'শুধু YouTube বা Facebook ভিডিওর লিংক দিন।');

                return;
            }
            // Facebook gives us no thumbnail, so one must be uploaded.
            $existing = $this->route('video')?->thumbnail_path;
            if ($parsed['provider'] === 'facebook' && ! $this->hasFile('thumbnail') && ! $this->filled('thumbnail_media') && ! $existing) {
                $validator->errors()->add('thumbnail', 'Facebook ভিডিওর জন্য থাম্বনেইল ছবি আপলোড করুন।');
            }
        }];
    }

    public function attributes(): array
    {
        return ['title' => 'শিরোনাম', 'video_url' => 'ভিডিও লিংক', 'thumbnail' => 'থাম্বনেইল', 'description' => 'বিবরণ', 'published_at' => 'প্রকাশের সময়'];
    }
}
