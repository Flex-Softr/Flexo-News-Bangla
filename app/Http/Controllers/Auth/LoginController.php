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
        $login = trim((string) $request->validated('login'));
        // an "@" means email; usernames can never contain one
        $field = str_contains($login, '@') ? 'email' : 'username';
        $credentials = [$field => $field === 'username' ? strtolower($login) : $login, 'password' => $request->validated('password')];

        // `is_active => true` makes deactivated staff unable to log in.
        $ok = Auth::attempt([...$credentials, 'is_active' => true], $request->boolean('remember'));

        if (! $ok) {
            \Illuminate\Support\Facades\Log::warning('Failed admin login', ['login' => mb_substr($login, 0, 60), 'ip' => $request->ip()]);
            // One generic message: never reveal whether the email / username exists.
            throw ValidationException::withMessages(['login' => trans('auth.failed')]);
        }

        // Second step: staff who turned on two-step login must also give the 6-digit code.
        $user = Auth::user();
        if ($user->hasTwoFactor()) {
            Auth::logout();
            $request->session()->regenerate();
            $request->session()->put('2fa', ['id' => $user->id, 'remember' => $request->boolean('remember'), 'at' => time(), 'intended' => $request->session()->get('url.intended')]);

            return redirect()->route('two-factor.challenge');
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
