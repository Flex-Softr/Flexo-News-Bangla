<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SettingsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('manage-settings') ?? false;
    }

    /** Rules are generated from config/settings.php so they can never drift from the form. */
    public function rules(): array
    {
        $rules = [];

        foreach (collect(config('settings.fields'))->reject(fn ($f) => $f['hidden'] ?? false) as $key => $field) {
            $rules[$key] = match ($field['type']) {
                'text', 'textarea', 'secret' => array_filter(['nullable', 'string', 'max:'.($field['max'] ?? 255), isset($field['pattern']) ? 'regex:'.$field['pattern'] : null]),
                'color' => ['nullable', 'regex:/^#[0-9a-fA-F]{6}$/'],
                'number' => ['nullable', 'integer', 'min:'.($field['min'] ?? 0), 'max:'.($field['max'] ?? 1000)],
                'select' => ['nullable', Rule::in(array_keys($field['options']))],
                'font' => ['nullable', Rule::in(array_keys(app(\App\Services\FontService::class)->all()))],
                'toggle' => ['nullable', 'boolean'],
                'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:'.config('portal.images.max_upload_kb')],
            };
        }

        // an image can also be chosen from the media library
        foreach (collect(config('settings.fields'))->filter(fn ($f) => ($f['type'] ?? null) === 'image') as $key => $field) {
            $rules[$key.'_media'] = ['nullable', 'integer', 'exists:media,id'];
        }

        return $rules;
    }

    public function attributes(): array
    {
        return collect(config('settings.fields'))->map(fn ($f) => $f['label'])->all();
    }
}
