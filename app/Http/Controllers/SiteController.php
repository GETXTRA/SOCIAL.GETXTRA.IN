<?php

namespace App\Http\Controllers;

use App\Models\BlogPost;
use App\Models\ContactMessage;
use App\Models\DataDeletionRequest;
use App\Models\Plan;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class SiteController extends Controller
{
    public function home(): View
    {
        return view('site.home', ['plans' => Plan::active()->get()]);
    }

    public function features(): View
    {
        return view('site.features');
    }

    public function instagram(): View
    {
        return view('site.instagram');
    }

    public function facebook(): View
    {
        return view('site.facebook');
    }

    public function aiStudio(): View
    {
        return view('site.ai-studio');
    }

    public function pricing(): View
    {
        return view('site.pricing', ['plans' => Plan::active()->get()]);
    }

    public function demo(): View
    {
        return view('site.demo');
    }

    public function integrations(): View
    {
        return view('site.integrations');
    }

    public function blog(): View
    {
        return view('site.blog.index', ['posts' => BlogPost::published()->paginate(9)]);
    }

    public function blogPost(BlogPost $post): View
    {
        abort_if($post->published_at === null || $post->published_at->isFuture(), 404);

        return view('site.blog.show', [
            'post' => $post,
            'related' => BlogPost::published()->whereKeyNot($post->id)->limit(3)->get(),
        ]);
    }

    public function help(): View
    {
        return view('site.help', ['articles' => trans('help.articles')]);
    }

    public function contact(): View
    {
        return view('site.contact');
    }

    public function submitContact(Request $request): RedirectResponse
    {
        // Honeypot: bots fill hidden fields.
        if ($request->filled('website')) {
            return back()->with('status', __('Thanks! We will get back to you shortly.'));
        }

        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:30'],
            'subject' => ['nullable', 'string', 'max:150'],
            'message' => ['required', 'string', 'max:5000'],
            'type' => ['nullable', Rule::in(['contact', 'demo'])],
        ]);

        ContactMessage::create($data + ['type' => $data['type'] ?? 'contact', 'ip_address' => $request->ip()]);

        return back()->with('status', __('Thanks! We will get back to you shortly.'));
    }

    public function privacy(): View
    {
        return view('site.legal.privacy');
    }

    public function terms(): View
    {
        return view('site.legal.terms');
    }

    public function refund(): View
    {
        return view('site.legal.refund');
    }

    public function dataDeletion(): View
    {
        return view('site.legal.data-deletion');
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
        $deletion = DataDeletionRequest::where('confirmation_code', $code)->firstOrFail();

        return view('site.legal.data-deletion-status', ['deletion' => $deletion]);
    }
}
