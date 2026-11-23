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

    /** @return array<string, mixed> */
    public function rules(): array
    {
        /** @var User|null $user */
        $user = $this->route('user');

        return [
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:150', Rule::unique('users', 'email')->ignore($user?->id)],
            'role' => ['required', Rule::enum(UserRole::class)],
            'is_active' => ['nullable', 'boolean'],
            'bio' => ['nullable', 'string', 'max:255'],
            // Required when creating; optional (leave blank = keep) when editing.
            'password' => [$user ? 'nullable' : 'required', 'string', Password::min(10)],
        ];
    }

    public function attributes(): array
    {
        return ['name' => 'নাম', 'email' => 'ইমেইল', 'role' => 'ভূমিকা', 'password' => 'পাসওয়ার্ড', 'bio' => 'পরিচিতি'];
    }
}
