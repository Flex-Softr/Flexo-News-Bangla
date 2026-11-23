<?php

namespace App\Http\Requests\Admin;

use App\Enums\HomeLayout;
use App\Models\Category;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class CategoryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('manage-categories') ?? false;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        /** @var Category|null $category */
        $category = $this->route('category');

        return [
            'name' => ['required', 'string', 'max:80'],
            'slug' => ['nullable', 'string', 'max:100', Rule::unique('categories', 'slug')->ignore($category?->id)],
            'description' => ['nullable', 'string', 'max:255'],
            'parent_id' => ['nullable', 'integer', Rule::exists('categories', 'id')],
            'position' => ['nullable', 'integer', 'min:0', 'max:65000'],
            'show_in_menu' => ['nullable', 'boolean'],
            'show_on_home' => ['nullable', 'boolean'],
            'home_layout' => ['nullable', Rule::enum(HomeLayout::class)],
            'home_limit' => ['nullable', 'integer', 'min:1', 'max:12'],
            'color' => ['nullable', 'regex:/^#[0-9a-fA-F]{6}$/'],
        ];
    }

    /** Menu depth is limited to two levels, and a category cannot be its own parent. */
    public function after(): array
    {
        return [function (Validator $validator) {
            $parentId = $this->integer('parent_id');
            if (! $parentId) {
                return;
            }
            /** @var Category|null $category */
            $category = $this->route('category');

            if ($category && $parentId === $category->id) {
                $validator->errors()->add('parent_id', 'বিভাগ নিজেই নিজের প্যারেন্ট হতে পারে না।');
            } elseif (Category::query()->whereKey($parentId)->whereNotNull('parent_id')->exists()) {
                $validator->errors()->add('parent_id', 'সাব-বিভাগের নিচে আর সাব-বিভাগ করা যায় না (সর্বোচ্চ দুই স্তর)।');
            } elseif ($category && $category->children()->exists()) {
                $validator->errors()->add('parent_id', 'এই বিভাগের নিজের সাব-বিভাগ আছে, তাই এটিকে অন্যের নিচে রাখা যাবে না।');
            }
        }];
    }

    public function attributes(): array
    {
        return ['name' => 'নাম', 'slug' => 'স্লাগ', 'description' => 'বিবরণ', 'position' => 'ক্রম', 'parent_id' => 'প্যারেন্ট', 'home_limit' => 'সংবাদ সংখ্যা', 'color' => 'রং'];
    }
}
