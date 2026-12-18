<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\Audit;
use App\Support\Settings;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SettingsController extends Controller
{
    /** Keys stored encrypted. Empty input keeps the existing value. */
    private const SECRET_KEYS = ['meta.app_secret', 'meta.webhook_verify_token'];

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
            'maintenance_message' => ['nullable', 'string', 'max:500'],
            'meta_app_id' => ['nullable', 'string', 'max:50', 'regex:/^\d*$/'],
            'meta_login_config_id' => ['nullable', 'string', 'max:50', 'regex:/^\d*$/'],
            'meta_app_secret' => ['nullable', 'string', 'max:100'],
            'meta_graph_version' => ['nullable', 'string', 'max:10', 'regex:/^v\d+\.\d+$/'],
            'meta_webhook_verify_token' => ['nullable', 'string', 'max:100'],
        ]);

        $values = [
            'brand.name' => $data['brand_name'],
            'maintenance.enabled' => $request->boolean('maintenance_enabled'),
            'maintenance.message' => $data['maintenance_message'] ?? null,
            'meta.app_id' => $data['meta_app_id'] ?? null,
            'meta.login_config_id' => $data['meta_login_config_id'] ?? null,
            'meta.graph_version' => $data['meta_graph_version'] ?? 'v23.0',
        ];

        foreach (['meta_app_secret' => 'meta.app_secret', 'meta_webhook_verify_token' => 'meta.webhook_verify_token'] as $input => $key) {
            if (filled($data[$input] ?? null)) {
                $values[$key] = $data[$input];
            }
        }

        $settings->setMany($values, self::SECRET_KEYS);

        Audit::log('admin.settings_updated', null, ['keys' => array_keys($values)], workspaceId: null);

        return back()->with('status', __('Settings saved.'));
    }
}
