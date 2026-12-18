<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\Audit;
use App\Support\Settings;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Throwable;

class SettingsController extends Controller
{
    /** Keys stored encrypted. Empty input keeps the existing value. */
    private const SECRET_KEYS = ['mail.password', 'meta.app_secret', 'meta.webhook_verify_token'];

    public function edit(Settings $settings): View
    {
        return view('admin.settings', [
            's' => $settings,
            'secretsSet' => collect(self::SECRET_KEYS)->mapWithKeys(fn ($k) => [$k => filled($settings->get($k))]),
        ]);
    }

    public function update(Request $request, Settings $settings): RedirectResponse
    {
        $data = $request->validate([
            'brand_name' => ['required', 'string', 'max:100'],
            'brand_tagline' => ['nullable', 'string', 'max:150'],
            'brand_support_email' => ['nullable', 'email', 'max:255'],
            'trial_days' => ['required', 'integer', 'min:0', 'max:365'],
            'maintenance_message' => ['nullable', 'string', 'max:500'],

            'mail_mailer' => ['required', Rule::in(['log', 'smtp', 'sendmail'])],
            'mail_host' => ['nullable', 'string', 'max:255'],
            'mail_port' => ['nullable', 'integer', 'between:1,65535'],
            'mail_username' => ['nullable', 'string', 'max:255'],
            'mail_password' => ['nullable', 'string', 'max:255'],
            'mail_scheme' => ['nullable', Rule::in(['smtp', 'smtps'])],
            'mail_from_address' => ['nullable', 'email', 'max:255'],
            'mail_from_name' => ['nullable', 'string', 'max:100'],

            'meta_app_id' => ['nullable', 'string', 'max:50', 'regex:/^\d*$/'],
            'meta_app_secret' => ['nullable', 'string', 'max:100'],
            'meta_graph_version' => ['nullable', 'string', 'max:10', 'regex:/^v\d+\.\d+$/'],
            'meta_webhook_verify_token' => ['nullable', 'string', 'max:100'],
        ]);

        $values = [
            'brand.name' => $data['brand_name'],
            'brand.tagline' => $data['brand_tagline'] ?? null,
            'brand.support_email' => $data['brand_support_email'] ?? null,
            'billing.trial_days' => (string) $data['trial_days'],
            'auth.registration_enabled' => $request->boolean('registration_enabled'),
            'auth.require_email_verification' => $request->boolean('require_email_verification'),
            'maintenance.enabled' => $request->boolean('maintenance_enabled'),
            'maintenance.message' => $data['maintenance_message'] ?? null,
            'mail.mailer' => $data['mail_mailer'],
            'mail.host' => $data['mail_host'] ?? null,
            'mail.port' => isset($data['mail_port']) ? (string) $data['mail_port'] : null,
            'mail.username' => $data['mail_username'] ?? null,
            'mail.scheme' => $data['mail_scheme'] ?? null,
            'mail.from_address' => $data['mail_from_address'] ?? null,
            'mail.from_name' => $data['mail_from_name'] ?? null,
            'meta.app_id' => $data['meta_app_id'] ?? null,
            'meta.graph_version' => $data['meta_graph_version'] ?? 'v23.0',
        ];

        foreach (['mail_password' => 'mail.password', 'meta_app_secret' => 'meta.app_secret', 'meta_webhook_verify_token' => 'meta.webhook_verify_token'] as $input => $key) {
            if (filled($data[$input] ?? null)) {
                $values[$key] = $data[$input];
            }
        }

        $settings->setMany($values, self::SECRET_KEYS);

        Audit::log('admin.settings_updated', null, ['keys' => array_keys($values)], workspaceId: null);

        return back()->with('status', __('Settings saved.'));
    }

    public function testMail(Request $request): RedirectResponse
    {
        try {
            Mail::raw(__('This is a test email from :app. Your mail settings work.', ['app' => brand()['name']]), function ($message) use ($request) {
                $message->to($request->user()->email)->subject(__('Test email from :app', ['app' => brand()['name']]));
            });
        } catch (Throwable $e) {
            return back()->withErrors(['mail' => __('Sending failed: :error', ['error' => $e->getMessage()])]);
        }

        return back()->with('status', __('Test email sent to :email.', ['email' => $request->user()->email]));
    }
}
