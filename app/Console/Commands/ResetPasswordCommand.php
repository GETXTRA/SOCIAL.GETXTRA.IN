<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Support\Audit;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;

/**
 * Account recovery without email. Run from cPanel → Terminal:
 *   php artisan socialxtra:reset-password you@example.com
 */
class ResetPasswordCommand extends Command
{
    protected $signature = 'socialxtra:reset-password
        {email : Account email}
        {--disable-2fa : Also turn off two-factor authentication}';

    protected $description = 'Set a new password for an account (and optionally turn off 2FA)';

    public function handle(): int
    {
        $user = User::where('email', strtolower($this->argument('email')))->first();

        if (! $user) {
            $this->error('No account with that email.');

            return self::FAILURE;
        }

        $password = (string) $this->secret('New password');
        $validator = Validator::make(
            ['password' => $password, 'password_confirmation' => (string) $this->secret('Confirm password')],
            ['password' => ['required', 'confirmed', Password::defaults()]],
        );

        if ($validator->fails()) {
            $this->error($validator->errors()->first('password'));

            return self::FAILURE;
        }

        $user->forceFill(['password' => $password, 'remember_token' => null, 'status' => 'active'])->save();

        if ($this->option('disable-2fa')) {
            $user->forceFill([
                'two_factor_secret' => null,
                'two_factor_confirmed_at' => null,
                'two_factor_recovery_codes' => null,
                'two_factor_last_timestep' => null,
            ])->save();
        }

        Audit::log('auth.password_reset_cli', $user, ['disable_2fa' => (bool) $this->option('disable-2fa')], userId: $user->id);
        $this->info('Password updated for '.$user->email.'.');

        return self::SUCCESS;
    }
}
