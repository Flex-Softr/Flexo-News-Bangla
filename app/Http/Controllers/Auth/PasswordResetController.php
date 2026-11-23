<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\MailConfig;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password as PasswordRule;
use Throwable;

/** "Forgot password": emails a one-hour link. Works with an email address or a username. */
class PasswordResetController extends Controller
{
    public function request()
    {
        return view('auth.forgot', ['mailReady' => MailConfig::ready()]);
    }

    public function send(Request $request): RedirectResponse
    {
        $data = $request->validate(['login' => ['required', 'string', 'max:150']]);
        $login = trim($data['login']);

        $user = User::query()
            ->where('is_active', true)
            ->where(str_contains($login, '@') ? 'email' : 'username', str_contains($login, '@') ? $login : strtolower($login))
            ->first();

        if ($user && MailConfig::ready()) {
            try {
                MailConfig::apply();
                Password::broker()->sendResetLink(['email' => $user->email]);
            } catch (Throwable $e) {
                // never tell the visitor (it would reveal which accounts exist); the owner finds it in the log
                Log::error('Password reset email failed: '.$e->getMessage());
            }
        }

        // The same answer for every case: do not reveal whether the account exists.
        return back()->with('status', 'যদি এই তথ্যের কোনো অ্যাকাউন্ট থাকে, তার ইমেইলে পাসওয়ার্ড রিসেটের লিংক পাঠানো হয়েছে (১ ঘণ্টা কার্যকর)। স্প্যাম ফোল্ডারও দেখুন।');
    }

    public function form(Request $request, string $token)
    {
        return view('auth.reset', ['token' => $token, 'email' => (string) $request->query('email')]);
    }

    public function reset(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'token' => ['required', 'string'],
            'email' => ['required', 'email'],
            'password' => ['required', 'confirmed', PasswordRule::min(10)],
        ], [
            'password.confirmed' => 'দুই জায়গার পাসওয়ার্ড মেলেনি।',
            'password.min' => 'পাসওয়ার্ড অন্তত ১০ অক্ষরের হতে হবে।',
        ], ['password' => 'পাসওয়ার্ড']);

        $status = Password::reset($data, function (User $user, string $password) {
            $user->forceFill(['password' => $password, 'remember_token' => Str::random(60)])->save();
            event(new PasswordReset($user));
        });

        if ($status !== Password::PASSWORD_RESET) {
            return back()->withInput($request->only('email'))
                ->withErrors(['email' => 'লিংকটির মেয়াদ শেষ হয়েছে বা ঠিক নয়। আবার "পাসওয়ার্ড ভুলে গেছেন?" থেকে নতুন লিংক নিন।']);
        }

        return redirect()->route('login')->with('status', 'পাসওয়ার্ড বদলানো হয়েছে। নতুন পাসওয়ার্ড দিয়ে লগইন করুন।');
    }
}
