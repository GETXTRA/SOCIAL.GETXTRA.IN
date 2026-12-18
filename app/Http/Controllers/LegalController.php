<?php

namespace App\Http\Controllers;

use App\Models\DataDeletionRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Privacy Policy, Terms and Data Deletion pages. Meta requires these public
 * URLs in the app settings before it approves permissions.
 */
class LegalController extends Controller
{
    public function privacy(): View
    {
        return view('legal.privacy');
    }

    public function terms(): View
    {
        return view('legal.terms');
    }

    public function dataDeletion(): View
    {
        return view('legal.data-deletion');
    }

    public function submitDataDeletion(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'email' => ['required', 'email', 'max:255'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $deletion = DataDeletionRequest::create([
            'source' => 'email',
            'email' => strtolower($data['email']),
            'user_id' => User::where('email', strtolower($data['email']))->value('id'),
            'notes' => $data['notes'] ?? null,
            'status' => 'pending',
        ]);

        return redirect()->route('legal.data-deletion.status', $deletion->confirmation_code);
    }

    public function dataDeletionStatus(string $code): View
    {
        return view('legal.data-deletion-status', [
            'deletion' => DataDeletionRequest::where('confirmation_code', $code)->firstOrFail(),
        ]);
    }
}
