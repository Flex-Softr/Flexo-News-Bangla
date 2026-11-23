<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rules\Password;

class PasswordController extends Controller
{
    public function edit()
    {
        return view('admin.password');
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'confirmed', Password::min(10)],
        ], [], [
            'current_password' => 'বর্তমান পাসওয়ার্ড',
            'password' => 'নতুন পাসওয়ার্ড',
        ]);

        $request->user()->update(['password' => $data['password']]);

        return back()->with('success', 'পাসওয়ার্ড পরিবর্তন হয়েছে।');
    }
}
