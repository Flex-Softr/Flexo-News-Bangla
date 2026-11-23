<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class LoginController extends Controller
{
    public function create()
    {
        return view('auth.login');
    }

    public function store(LoginRequest $request): RedirectResponse
    {
        $credentials = $request->safe()->only('email', 'password');

        // `is_active => true` makes deactivated staff unable to log in.
        $ok = Auth::attempt([...$credentials, 'is_active' => true], $request->boolean('remember'));

        if (! $ok) {
            // One generic message: never reveal whether the email exists.
            throw ValidationException::withMessages(['email' => trans('auth.failed')]);
        }

        // Prevents "session fixation" attacks.
        $request->session()->regenerate();

        return redirect()->intended(route('admin.dashboard'));
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
