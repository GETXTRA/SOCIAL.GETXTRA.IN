<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ContactMessage;
use App\Models\DataDeletionRequest;
use App\Support\Audit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class InboxController extends Controller
{
    public function messages(): View
    {
        $messages = ContactMessage::latest()->paginate(25);
        ContactMessage::whereIn('id', $messages->pluck('id'))->where('status', 'new')->update(['status' => 'read']);

        return view('admin.messages', ['messages' => $messages]);
    }

    public function deletions(): View
    {
        return view('admin.deletions', ['deletions' => DataDeletionRequest::with('user:id,name,email')->latest()->paginate(25)]);
    }

    public function completeDeletion(Request $request, DataDeletionRequest $deletion): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['required', Rule::in(['completed', 'rejected'])],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $deletion->fill($data + ['completed_at' => now()])->save();
        Audit::log('admin.data_deletion_'.$data['status'], $deletion, workspaceId: null);

        return back()->with('status', __('Request updated.'));
    }
}
