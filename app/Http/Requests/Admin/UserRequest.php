<?php

namespace App\Http\Requests\Admin;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class UserRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('manage-users') ?? false;
    }

    /** compare usernames in lower case so "Ali" and "ali" count as the same */
    protected function prepareForValidation(): void
    {
        if (is_string($this->input('username'))) {
            $this->merge(['username' => strtolower(trim($this->input('username')))]);
        }
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        /** @var User|null $user */
        $user = $this->route('user');

        return [
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:150', Rule::unique('users', 'email')->ignore($user?->id)],
            // login name: letters, digits, dot, dash, underscore (no "@", so it can never look like an email)
            'username' => ['required', 'string', 'regex:/^[A-Za-z0-9][A-Za-z0-9._-]{2,29}$/', Rule::unique('users', 'username')->ignore($user?->id)],
            'role' => ['required', Rule::enum(UserRole::class)],
            'is_active' => ['nullable', 'boolean'],
            'bio' => ['nullable', 'string', 'max:255'],
            'designation' => ['nullable', 'string', 'max:120'],
            'avatar' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
            'remove_avatar' => ['nullable', 'boolean'],
            // Required when creating; optional (leave blank = keep) when editing.
            'password' => [$user ? 'nullable' : 'required', 'string', Password::min(10)],
        ];
    }

    public function messages(): array
    {
        return ['username.regex' => 'ইউজারনেম ৩-৩০ অক্ষরের হতে হবে; শুধু ইংরেজি অক্ষর, সংখ্যা, . - _ ব্যবহার করা যাবে।'];
    }

    public function attributes(): array
    {
        return ['name' => 'নাম', 'email' => 'ইমেইল', 'username' => 'ইউজারনেম', 'role' => 'ভূমিকা', 'password' => 'পাসওয়ার্ড', 'bio' => 'পরিচিতি', 'designation' => 'পদবি', 'avatar' => 'ছবি'];
    }
}
