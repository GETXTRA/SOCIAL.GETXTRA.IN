<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Http\Controllers\OnboardingController;
use App\Support\Audit;
use App\Support\CurrentWorkspace;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class WorkspaceSettingsController extends Controller
{
    public function edit(CurrentWorkspace $current): View
    {
        return view('settings.workspace', [
            'workspace' => $current->get(),
            'timezones' => timezone_identifiers_list(),
            'tones' => OnboardingController::TONES,
        ]);
    }

    public function update(Request $request, CurrentWorkspace $current): RedirectResponse
    {
        $workspace = $current->get();

        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'industry' => ['nullable', 'string', 'max:100'],
            'timezone' => ['required', 'timezone:all'],
            'default_language' => ['required', Rule::in(['en', 'hi', 'hinglish'])],
            'brand_tone' => ['nullable', Rule::in(OnboardingController::TONES)],
            'brand_description' => ['nullable', 'string', 'max:1000'],
        ]);

        $settings = $workspace->settings ?? [];
        data_set($settings, 'brand_voice.tone', $data['brand_tone'] ?? null);
        data_set($settings, 'brand_voice.description', $data['brand_description'] ?? null);

        $workspace->fill([
            'name' => $data['name'],
            'industry' => $data['industry'] ?? null,
            'timezone' => $data['timezone'],
            'default_language' => $data['default_language'],
            'settings' => $settings,
        ])->save();

        Audit::log('workspace.updated', $workspace);

        return back()->with('status', __('Workspace saved.'));
    }
}
