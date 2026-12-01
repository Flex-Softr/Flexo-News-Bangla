<?php

namespace App\Http\Requests\Admin;

use App\Support\Slug;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PageRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('manage-pages') ?? false;
    }

    protected function prepareForValidation(): void
    {
        $slug = trim((string) $this->input('slug'));
        $this->merge(['slug' => Slug::make($slug !== '' ? $slug : (string) $this->input('title'), 100)]);
    }

    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:200'],
            'slug' => ['required', 'string', 'max:120', Rule::unique('pages', 'slug')->ignore($this->route('page'))],
            'body' => ['required', 'string', 'min:5'],
            'is_published' => ['nullable', 'boolean'],
            'show_in_footer' => ['nullable', 'boolean'],
        ];
    }

    public function attributes(): array
    {
        return ['title' => 'শিরোনাম', 'slug' => 'ঠিকানা', 'body' => 'পেজের লেখা'];
    }

    public function messages(): array
    {
        return ['slug.unique' => 'এই ঠিকানা আরেকটি পেজে আছে, অন্য নাম দিন।'];
    }
}
