<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Support\CurrentWorkspace;
use Illuminate\View\View;

class AuditLogController extends Controller
{
    public function index(CurrentWorkspace $current): View
    {
        return view('settings.audit', [
            'logs' => AuditLog::with('user:id,name,email')
                ->where('workspace_id', $current->id())
                ->latest('created_at')
                ->paginate(25),
        ]);
    }
}
