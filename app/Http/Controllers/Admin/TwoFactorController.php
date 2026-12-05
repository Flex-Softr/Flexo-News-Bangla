<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\Totp;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/** Two-step login (authenticator app) for the logged-in staff member's own account. */
class TwoFactorController extends Controller
{
    public function show(Request $request, Totp $totp)
    {
        $user = $request->user();
        $secret = ! $user->hasTwoFactor() && $user->two_factor_secret ? Crypt::decryptString($user->two_factor_secret) : null;

        return view('admin.two-factor', [
            'user' => $user,
            'secret' => $secret,
            'uri' => $secret ? $totp->uri($secret, $user->email, setting('site_name') ?: config('app.name')) : null,
            'codes' => session('recovery_codes'),
        ]);
    }

    public function start(Request $request, Totp $totp): RedirectResponse
    {
        $user = $request->user();
        abort_if($user->hasTwoFactor(), 403);
        $user->forceFill(['two_factor_secret' => Crypt::encryptString($totp->newSecret())])->save();

        return redirect()->route('admin.two-factor.show');
    }

    public function confirm(Request $request, Totp $totp): RedirectResponse
    {
        $user = $request->user();
        $request->validate(['code' => ['required', 'string']], ['code.required' => 'অ্যাপে দেখানো ৬ সংখ্যার কোডটি লিখুন।']);
        if ($user->hasTwoFactor() || ! $user->two_factor_secret || ! $totp->verify(Crypt::decryptString($user->two_factor_secret), $request->input('code'))) {
            return back()->withErrors(['code' => 'কোডটি ঠিক নয়। অ্যাপের বর্তমান কোড লিখুন।']);
        }

        $plain = collect(range(1, 8))->map(fn () => Str::lower(Str::random(5).'-'.Str::random(5)))->all();
        $user->forceFill([
            'two_factor_confirmed_at' => now(),
            'two_factor_recovery' => Crypt::encryptString(json_encode(array_map(fn ($c) => Hash::make(str_replace('-', '', $c)), $plain))),
        ])->save();

        return redirect()->route('admin.two-factor.show')->with('recovery_codes', $plain)->with('success', 'দুই ধাপে লগইন চালু হয়েছে।');
    }

    public function disable(Request $request): RedirectResponse
    {
        $request->validate(['password' => ['required', 'string']]);
        $user = $request->user();
        if (! Hash::check($request->input('password'), $user->password)) {
            return back()->withErrors(['password' => 'পাসওয়ার্ড ঠিক নয়।']);
        }
        $user->forceFill(['two_factor_secret' => null, 'two_factor_recovery' => null, 'two_factor_confirmed_at' => null])->save();

        return redirect()->route('admin.two-factor.show')->with('success', 'দুই ধাপে লগইন বন্ধ করা হয়েছে।');
    }
}
