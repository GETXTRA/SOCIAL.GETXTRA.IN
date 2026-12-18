<?php

namespace App\Http\Controllers;

use App\Support\CurrentWorkspace;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request, CurrentWorkspace $current): View
    {
        $workspace = $current->get();
        $user = $request->user();

        $checklist = [
            ['label' => __('Create your workspace'), 'done' => true, 'url' => null],
            ['label' => __('Set up your brand voice'), 'done' => (bool) $workspace->setting('brand_voice.tone'), 'url' => route('settings.workspace')],
            ['label' => __('Secure your account with two-factor authentication'), 'done' => $user->hasTwoFactorEnabled(), 'url' => route('settings.security')],
            ['label' => __('Invite your team'), 'done' => $workspace->members()->count() > 1, 'url' => $user->can('team.manage') ? route('settings.team') : null],
            ['label' => __('Connect a Facebook Page or Instagram account'), 'done' => false, 'url' => null, 'soon' => true],
        ];

        return view('dashboard', [
            'workspace' => $workspace,
            'checklist' => $checklist,
            'progress' => (int) round(collect($checklist)->where('done', true)->count() / count($checklist) * 100),
            'stats' => [
                'members' => $workspace->members()->count(),
                'trial_days' => $workspace->trialDaysLeft(),
                'accounts_limit' => $workspace->limit('social_accounts'),
                'ai_credits' => $workspace->limit('ai_credits'),
            ],
            'showTour' => $user->onboarding_tour_completed_at === null,
        ]);
    }

    public function completeTour(Request $request): JsonResponse
    {
        $request->user()->forceFill(['onboarding_tour_completed_at' => now()])->save();

        return response()->json(['ok' => true]);
    }
}
