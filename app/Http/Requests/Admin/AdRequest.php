<?php

namespace App\Http\Requests\Admin;

use App\Enums\AdSlot;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class AdRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('manage-ads') ?? false;
    }

    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:120'],
            'slot' => ['required', Rule::enum(AdSlot::class)],
            'type' => ['required', Rule::in(['image', 'code'])],
            'image_media' => ['nullable', 'integer', 'exists:media,id'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp,gif', 'max:'.config('portal.images.max_upload_kb')],
            'link_url' => ['nullable', 'url', 'max:500'],
            'new_tab' => ['nullable', 'boolean'],
            'code' => ['nullable', 'string', 'max:10000'],
            'is_active' => ['nullable', 'boolean'],
            'starts_at' => ['nullable', 'date'],
            'ends_at' => ['nullable', 'date', 'after_or_equal:starts_at'],
        ];
    }

    public function after(): array
    {
        return [function (Validator $validator) {
            $ad = $this->route('ad');

            if ($this->input('type') === 'image' && ! $this->hasFile('image') && ! $ad?->image_path) {
                $validator->errors()->add('image', 'বিজ্ঞাপনের ব্যানার ছবি আপলোড করুন।');
            }
            if ($this->input('type') === 'code') {
                if (blank($this->input('code'))) {
                    $validator->errors()->add('code', 'বিজ্ঞাপনের কোড লিখুন।');
                }
                // Raw HTML/JS runs on every visitor's browser: only admins may add it.
                if (! $this->user()->isAdmin()) {
                    $validator->errors()->add('type', 'কোড-ভিত্তিক বিজ্ঞাপন শুধু অ্যাডমিন যোগ করতে পারেন।');
                }
            }
        }];
    }

    public function attributes(): array
    {
        return ['title' => 'নাম', 'slot' => 'স্থান', 'image' => 'ব্যানার', 'link_url' => 'লিংক', 'starts_at' => 'শুরুর তারিখ', 'ends_at' => 'শেষের তারিখ', 'code' => 'কোড'];
    }
}
