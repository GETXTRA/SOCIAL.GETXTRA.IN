<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Plan;
use App\Models\Workspace;
use App\Support\Audit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class WorkspaceController extends Controller
{
    public const STATUSES = ['trialing', 'active', 'past_due', 'expired', 'cancelled'];

    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q'));

        return view('admin.workspaces.index', [
            'workspaces' => Workspace::with(['owner:id,name,email', 'plan:id,name'])
                ->withCount('members')
                ->when($search !== '', fn ($q) => $q->where('name', 'like', '%'.addcslashes($search, '%_\\').'%'))
                ->latest()
                ->paginate(25)
                ->withQueryString(),
            'plans' => Plan::orderBy('sort_order')->get(['id', 'name']),
            'statuses' => self::STATUSES,
            'search' => $search,
        ]);
    }

    public function update(Request $request, Workspace $workspace): RedirectResponse
    {
        $data = $request->validate([
            'plan_id' => ['nullable', 'exists:plans,id'],
            'subscription_status' => ['required', Rule::in(self::STATUSES)],
            'trial_ends_at' => ['nullable', 'date'],
        ]);

        $workspace->forceFill($data)->save();
        Audit::log('admin.workspace_updated', $workspace, $data, workspaceId: $workspace->id);

        return back()->with('status', __('Workspace updated.'));
    }
}
