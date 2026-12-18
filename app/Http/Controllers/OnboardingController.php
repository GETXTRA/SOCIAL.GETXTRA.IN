<?php

namespace App\Http\Controllers;

use App\Support\Audit;
use App\Support\CurrentWorkspace;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class OnboardingController extends Controller
{
    public const TONES = ['friendly', 'professional', 'playful', 'inspirational', 'bold', 'informative'];

    public const GOALS = ['grow_followers', 'generate_leads', 'sell_products', 'save_time', 'customer_support', 'brand_awareness'];

    public function show(CurrentWorkspace $current): View|RedirectResponse
    {
        $workspace = $current->get();

        if ($workspace->onboarded_at !== null) {
            return redirect()->route('dashboard');
        }

        return view('onboarding.show', [
            'workspace' => $workspace,
            'timezones' => timezone_identifiers_list(),
            'tones' => self::TONES,
            'goals' => self::GOALS,
        ]);
    }

    public function store(Request $request, CurrentWorkspace $current): RedirectResponse
    {
        $workspace = $current->get();
        abort_unless($request->user()->id === $workspace->owner_id, 403);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'industry' => ['nullable', 'string', 'max:100'],
            'timezone' => ['required', 'timezone:all'],
            'default_language' => ['required', Rule::in(['en', 'hi', 'hinglish'])],
            'brand_tone' => ['nullable', Rule::in(self::TONES)],
            'brand_description' => ['nullable', 'string', 'max:1000'],
            'goals' => ['nullable', 'array'],
            'goals.*' => [Rule::in(self::GOALS)],
        ]);

        $workspace->fill([
            'name' => $data['name'],
            'industry' => $data['industry'] ?? null,
            'timezone' => $data['timezone'],
            'default_language' => $data['default_language'],
            'settings' => array_merge($workspace->settings ?? [], [
                // Used by the AI Content Studio (Phase 3) as the default brand voice.
                'brand_voice' => [
                    'tone' => $data['brand_tone'] ?? 'friendly',
                    'description' => $data['brand_description'] ?? null,
                ],
                'goals' => $data['goals'] ?? [],
            ]),
        ]);
        $workspace->onboarded_at = now();
        $workspace->save();

        Audit::log('workspace.onboarded', $workspace);

        return redirect()->route('dashboard')->with('status', __('Welcome to :name! Your workspace is ready.', ['name' => brand()['name']]));
    }
}
