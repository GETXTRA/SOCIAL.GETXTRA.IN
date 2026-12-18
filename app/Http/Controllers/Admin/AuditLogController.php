<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AuditLogController extends Controller
{
    public function index(Request $request): View
    {
        $action = trim((string) $request->query('action'));

        return view('admin.audit', [
            'logs' => AuditLog::with(['user:id,name,email', 'workspace:id,name'])
                ->when($action !== '', fn ($q) => $q->where('action', 'like', addcslashes($action, '%_\\').'%'))
                ->latest('created_at')
                ->paginate(50)
                ->withQueryString(),
            'action' => $action,
        ]);
    }
}
