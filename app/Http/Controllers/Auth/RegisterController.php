<?php

namespace App\Http\Controllers\Auth;

use App\Actions\CreateWorkspace;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\Audit;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;
use Throwable;

class RegisterController extends Controller
{
    public function show(Request $request): View
    {
        abort_unless(settings()->bool('auth.registration_enabled', true), 403, __('Registration is currently closed.'));

        return view('auth.register', ['email' => $request->query('email')]);
    }

    public function store(Request $request, CreateWorkspace $createWorkspace): RedirectResponse
    {
        abort_unless(settings()->bool('auth.registration_enabled', true), 403, __('Registration is currently closed.'));

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'workspace' => ['required', 'string', 'max:100'],
            'password' => ['required', 'confirmed', Password::defaults()],
            'terms' => ['accepted'],
        ]);

        $user = DB::transaction(function () use ($data, $request, $createWorkspace) {
            $user = User::create([
                'name' => $data['name'],
                'email' => strtolower($data['email']),
                'password' => $data['password'],
                'locale' => app()->getLocale(),
            ]);

            $createWorkspace->handle($user, $data['workspace'], [
                'default_language' => app()->getLocale(),
            ]);

            return $user;
        });

        event(new Registered($user));
        Audit::log('auth.registered', $user, userId: $user->id);

        if (settings()->bool('auth.require_email_verification')) {
            try {
                $user->sendEmailVerificationNotification();
            } catch (Throwable $e) {
                report($e);
            }
        }

        Auth::login($user);
        $request->session()->regenerate();

        // Returns to a pending invitation link if the user came from one.
        return redirect()->intended(route('onboarding.show'));
    }
}
