<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\Audit;
use App\Support\Totp;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class TwoFactorChallengeController extends Controller
{
    public function show(Request $request): View|RedirectResponse
    {
        if (! $this->pendingUser($request)) {
            return redirect()->route('login');
        }

        return view('auth.two-factor-challenge');
    }

    public function store(Request $request, Totp $totp): RedirectResponse
    {
        $user = $this->pendingUser($request);

        if (! $user) {
            return redirect()->route('login')->withErrors(['email' => __('Your login session expired. Please sign in again.')]);
        }

        $request->validate([
            'code' => ['nullable', 'string', 'max:10'],
            'recovery_code' => ['nullable', 'string', 'max:30'],
        ]);

        if ($code = $request->input('code')) {
            $step = $totp->verify($user->two_factor_secret, $code, $user->two_factor_last_timestep);

            if ($step === null) {
                Audit::log('auth.two_factor_failed', $user, userId: $user->id);
                throw ValidationException::withMessages(['code' => __('The code is invalid or has already been used.')]);
            }

            $user->forceFill(['two_factor_last_timestep' => $step])->save();
        } elseif ($recovery = $request->input('recovery_code')) {
            $codes = $user->two_factor_recovery_codes ?? [];
            $match = collect($codes)->first(fn (string $c) => hash_equals($c, trim($recovery)));

            if ($match === null) {
                Audit::log('auth.two_factor_failed', $user, userId: $user->id);
                throw ValidationException::withMessages(['recovery_code' => __('The recovery code is invalid.')]);
            }

            // Recovery codes are single use.
            $user->forceFill(['two_factor_recovery_codes' => array_values(array_diff($codes, [$match]))])->save();
            Audit::log('auth.recovery_code_used', $user, userId: $user->id);
        } else {
            throw ValidationException::withMessages(['code' => __('Enter the code from your authenticator app.')]);
        }

        $remember = (bool) $request->session()->pull('login.remember', false);
        $request->session()->forget(['login.id', 'login.expires']);

        return LoginController::completeLogin($request, $user, $remember);
    }

    private function pendingUser(Request $request): ?User
    {
        $id = $request->session()->get('login.id');
        $expires = (int) $request->session()->get('login.expires', 0);

        if (! $id || $expires < now()->timestamp) {
            return null;
        }

        $user = User::find($id);

        return $user && $user->hasTwoFactorEnabled() ? $user : null;
    }
}
