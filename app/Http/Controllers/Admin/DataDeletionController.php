<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\DataDeletionRequest;
use App\Support\Audit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class DataDeletionController extends Controller
{
    public function index(): View
    {
        return view('admin.deletions', ['deletions' => DataDeletionRequest::with('user:id,name,email')->latest()->paginate(25)]);
    }

    public function update(Request $request, DataDeletionRequest $deletion): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['required', Rule::in(['completed', 'rejected'])],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $deletion->fill($data + ['completed_at' => now()])->save();
        Audit::log('admin.data_deletion_'.$data['status'], $deletion);

        return back()->with('status', __('Request updated.'));
    }
}
