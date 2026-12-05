<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\Totp;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

class TwoFactorChallengeController extends Controller
{
    public function create(Request $request)
    {
        abort_unless($this->pending($request), 404);

        return view('auth.two-factor');
    }

    public function store(Request $request, Totp $totp): RedirectResponse
    {
        $pending = $this->pending($request);
        if (! $pending) {
            return redirect()->route('login');
        }
        $user = User::query()->where('is_active', true)->find($pending['id']);
        if (! $user || ! $user->hasTwoFactor()) {
            return redirect()->route('login');
        }

        $input = trim((string) $request->input('code'));
        $ok = $totp->verify(Crypt::decryptString($user->two_factor_secret), $input) || $this->useRecoveryCode($user, $input);

        if (! $ok) {
            Log::warning('Failed 2-step code', ['user' => $user->id, 'ip' => $request->ip()]);
            throw ValidationException::withMessages(['code' => 'কোডটি ঠিক নয়। আবার চেষ্টা করুন।']);
        }

        $request->session()->forget('2fa');
        Auth::login($user, (bool) $pending['remember']);
        $request->session()->regenerate();
        if (! empty($pending['intended'])) {
            $request->session()->put('url.intended', $pending['intended']);
        }

        return redirect()->intended(route('admin.dashboard'));
    }

    /** @return array{id:int,remember:bool,at:int,intended:?string}|null  valid for 10 minutes after the password step */
    private function pending(Request $request): ?array
    {
        $p = $request->session()->get('2fa');

        return is_array($p) && (time() - ($p['at'] ?? 0)) < 600 ? $p : null;
    }

    /** one-time backup codes (shown once when two-step login is switched on) */
    private function useRecoveryCode(User $user, string $input): bool
    {
        $input = strtolower(preg_replace('/[\s-]+/', '', $input) ?? '');
        if (strlen($input) < 8) {
            return false;
        }
        $hashes = json_decode(Crypt::decryptString((string) $user->two_factor_recovery), true) ?: [];
        foreach ($hashes as $i => $hash) {
            if (Hash::check($input, $hash)) {
                unset($hashes[$i]);
                $user->forceFill(['two_factor_recovery' => Crypt::encryptString(json_encode(array_values($hashes)))])->save();

                return true;
            }
        }

        return false;
    }
}
