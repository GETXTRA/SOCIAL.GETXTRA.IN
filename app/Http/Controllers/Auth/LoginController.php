<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\Audit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class LoginController extends Controller
{
    public function show(): View
    {
        return view('auth.login');
    }

    public function store(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string'],
        ]);

        $user = User::where('email', strtolower($credentials['email']))->first();

        if (! $user || ! Hash::check($credentials['password'], $user->password)) {
            Audit::log('auth.login_failed', null, ['email' => strtolower($credentials['email'])], userId: $user?->id);

            throw ValidationException::withMessages(['email' => __('These credentials do not match our records.')]);
        }

        if ($user->isSuspended()) {
            throw ValidationException::withMessages(['email' => __('Your account has been suspended. Please contact support.')]);
        }

        if ($user->hasTwoFactorEnabled()) {
            // Password is correct; hold the user id until the second factor is verified.
            $request->session()->put([
                'login.id' => $user->id,
                'login.remember' => $request->boolean('remember'),
                'login.expires' => now()->addMinutes(5)->timestamp,
            ]);

            return redirect()->route('two-factor.login');
        }

        return self::completeLogin($request, $user, $request->boolean('remember'));
    }

    public static function completeLogin(Request $request, User $user, bool $remember): RedirectResponse
    {
        Auth::login($user, $remember);
        $request->session()->regenerate();

        $user->forceFill(['last_login_at' => now(), 'last_login_ip' => $request->ip()])->save();
        Audit::log('auth.login', $user, userId: $user->id);

        return redirect()->intended($user->is_super_admin && $user->workspaces()->doesntExist()
            ? route('admin.dashboard')
            : route('dashboard'));
    }

    public function destroy(Request $request): RedirectResponse
    {
        Audit::log('auth.logout');

        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home');
    }
}
