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
        $isAdmin = $user->is_super_admin;

        $checklist = [
            ['label' => __('Set up your brand voice'), 'done' => (bool) $workspace->setting('brand_voice.tone'), 'url' => route('settings.workspace')],
            ['label' => __('Secure your account with two-factor authentication'), 'done' => $user->hasTwoFactorEnabled(), 'url' => route('settings.security')],
            ['label' => __('Add your Meta app ID and secret'), 'done' => filled(settings('meta.app_id')) && filled(settings('meta.app_secret')), 'url' => $isAdmin ? route('admin.settings.edit') : null],
            ['label' => __('Connect a Facebook Page or Instagram account'), 'done' => false, 'url' => null, 'soon' => true],
        ];

        return view('dashboard', [
            'workspace' => $workspace,
            'checklist' => $checklist,
            'progress' => (int) round(collect($checklist)->where('done', true)->count() / count($checklist) * 100),
            'showTour' => $user->onboarding_tour_completed_at === null,
        ]);
    }

    public function completeTour(Request $request): JsonResponse
    {
        $request->user()->forceFill(['onboarding_tour_completed_at' => now()])->save();

        return response()->json(['ok' => true]);
    }
}
