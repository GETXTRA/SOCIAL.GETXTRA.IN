<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Support\Audit;
use App\Support\Totp;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class SecurityController extends Controller
{
    public function show(Request $request, Totp $totp): View
    {
        $user = $request->user();
        $pending = $user->two_factor_secret !== null && $user->two_factor_confirmed_at === null;

        return view('settings.security', [
            'user' => $user,
            'pending' => $pending,
            'secret' => $pending ? $user->two_factor_secret : null,
            'otpauth' => $pending ? $totp->provisioningUri($user->two_factor_secret, $user->email, brand()['name']) : null,
            'recoveryCodes' => session('recovery_codes'),
        ]);
    }

    public function enable(Request $request, Totp $totp): RedirectResponse
    {
        $request->validate(['password' => ['required', 'current_password']]);

        $request->user()->forceFill([
            'two_factor_secret' => $totp->generateSecret(),
            'two_factor_confirmed_at' => null,
            'two_factor_recovery_codes' => null,
        ])->save();

        return back();
    }

    public function confirm(Request $request, Totp $totp): RedirectResponse
    {
        $request->validate(['code' => ['required', 'string']]);
        $user = $request->user();

        $step = $user->two_factor_secret ? $totp->verify($user->two_factor_secret, $request->input('code')) : null;

        if ($step === null) {
            throw ValidationException::withMessages(['code' => __('The code is invalid. Check the time on your phone and try again.')]);
        }

        $codes = self::newRecoveryCodes();

        $user->forceFill([
            'two_factor_confirmed_at' => now(),
            'two_factor_last_timestep' => $step,
            'two_factor_recovery_codes' => $codes,
        ])->save();

        Audit::log('security.two_factor_enabled', $user);

        return back()->with('status', __('Two-factor authentication is on.'))->with('recovery_codes', $codes);
    }

    public function regenerateCodes(Request $request): RedirectResponse
    {
        $request->validate(['password' => ['required', 'current_password']]);
        $user = $request->user();
        abort_unless($user->hasTwoFactorEnabled(), 400);

        $codes = self::newRecoveryCodes();
        $user->forceFill(['two_factor_recovery_codes' => $codes])->save();
        Audit::log('security.recovery_codes_regenerated', $user);

        return back()->with('recovery_codes', $codes);
    }

    public function disable(Request $request): RedirectResponse
    {
        $request->validate(['password' => ['required', 'current_password']]);
        $user = $request->user();

        $user->forceFill([
            'two_factor_secret' => null,
            'two_factor_confirmed_at' => null,
            'two_factor_recovery_codes' => null,
            'two_factor_last_timestep' => null,
        ])->save();

        Audit::log('security.two_factor_disabled', $user);

        return back()->with('status', __('Two-factor authentication is off.'));
    }

    /**
     * @return list<string>
     */
    public static function newRecoveryCodes(): array
    {
        return collect(range(1, 8))
            ->map(fn () => Str::lower(Str::random(5).'-'.Str::random(5)))
            ->all();
    }
}
