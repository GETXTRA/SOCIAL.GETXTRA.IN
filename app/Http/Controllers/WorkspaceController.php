<?php

namespace App\Http\Controllers;

use App\Actions\CreateWorkspace;
use App\Models\Workspace;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class WorkspaceController extends Controller
{
    public function create(): View
    {
        return view('workspaces.create');
    }

    public function store(Request $request, CreateWorkspace $createWorkspace): RedirectResponse
    {
        $data = $request->validate(['name' => ['required', 'string', 'max:100']]);

        $createWorkspace->handle($request->user(), $data['name']);

        return redirect()->route('onboarding.show');
    }

    public function switch(Request $request, Workspace $workspace): RedirectResponse
    {
        abort_unless($request->user()->switchWorkspace($workspace), 403);

        return redirect()->route('dashboard');
    }
}
