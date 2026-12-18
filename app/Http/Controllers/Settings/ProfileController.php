<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Support\Audit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public function edit(Request $request): View
    {
        return view('settings.profile', ['user' => $request->user()]);
    }

    public function update(Request $request): RedirectResponse
    {
        $user = $request->user();

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users')->ignore($user->id)],
            'locale' => ['required', Rule::in(array_keys(config('socialxtra.locales')))],
            'theme' => ['required', Rule::in(['light', 'dark', 'system'])],
        ]);

        $data['email'] = strtolower($data['email']);
        $emailChanged = $data['email'] !== $user->email;

        $user->fill($data);
        if ($emailChanged) {
            $user->email_verified_at = null;
        }
        $user->save();

        $request->session()->put('locale', $user->locale);
        Audit::log('profile.updated', $user, $emailChanged ? ['email_changed' => true] : []);

        return back()->with('status', __('Profile saved.'));
    }

    public function password(Request $request): RedirectResponse
    {
        $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'confirmed', Password::defaults()],
        ]);

        $user = $request->user();
        $user->forceFill(['password' => $request->input('password')])->save();

        // Sign out other devices that used the old password.
        Auth::logoutOtherDevices($request->input('password'));
        Audit::log('profile.password_changed', $user);

        return back()->with('status', __('Password updated.'));
    }
}
