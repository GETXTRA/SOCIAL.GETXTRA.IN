<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\User;
use App\Support\Audit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class UserController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q'));
        $status = $request->query('status');

        $users = User::query()
            ->withCount('workspaces')
            ->when($search !== '', fn ($q) => $q->where(fn ($q) => $q
                ->where('name', 'like', '%'.addcslashes($search, '%_\\').'%')
                ->orWhere('email', 'like', '%'.addcslashes($search, '%_\\').'%')))
            ->when(in_array($status, ['active', 'suspended'], true), fn ($q) => $q->where('status', $status))
            ->latest()
            ->paginate(25)
            ->withQueryString();

        return view('admin.users.index', compact('users', 'search', 'status'));
    }

    public function show(User $user): View
    {
        return view('admin.users.show', [
            'user' => $user->load('workspaces.plan'),
            'logs' => AuditLog::where('user_id', $user->id)->latest('created_at')->limit(20)->get(),
        ]);
    }

    public function updateStatus(Request $request, User $user): RedirectResponse
    {
        $data = $request->validate(['status' => ['required', Rule::in(['active', 'suspended'])]]);

        abort_if($user->is(auth()->user()), 403, __('You cannot suspend yourself.'));
        abort_if($user->is_super_admin && $data['status'] === 'suspended', 403, __('Super admins cannot be suspended.'));

        $user->forceFill(['status' => $data['status']])->save();

        if ($data['status'] === 'suspended') {
            // End all active database sessions for the user.
            if (config('session.driver') === 'database') {
                DB::table('sessions')->where('user_id', $user->id)->delete();
            }
            $user->forceFill(['remember_token' => null])->save();
        }

        Audit::log('admin.user_'.$data['status'], $user, workspaceId: null);

        return back()->with('status', __('User status updated.'));
    }
}
