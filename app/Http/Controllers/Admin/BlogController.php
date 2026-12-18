<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\BlogPost;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class BlogController extends Controller
{
    public function index(): View
    {
        return view('admin.blog.index', ['posts' => BlogPost::latest()->paginate(20)]);
    }

    public function create(): View
    {
        return view('admin.blog.form', ['post' => new BlogPost]);
    }

    public function store(Request $request): RedirectResponse
    {
        $post = new BlogPost;
        $post->author_id = $request->user()->id;
        $this->save($request, $post);

        return redirect()->route('admin.blog.index')->with('status', __('Post saved.'));
    }

    public function edit(BlogPost $post): View
    {
        return view('admin.blog.form', ['post' => $post]);
    }

    public function update(Request $request, BlogPost $post): RedirectResponse
    {
        $this->save($request, $post);

        return redirect()->route('admin.blog.index')->with('status', __('Post saved.'));
    }

    public function destroy(BlogPost $post): RedirectResponse
    {
        $post->delete();

        return back()->with('status', __('Post deleted.'));
    }

    private function save(Request $request, BlogPost $post): void
    {
        $request->merge(['slug' => Str::slug($request->input('slug') ?: $request->input('title'))]);

        $data = $request->validate([
            'title' => ['required', 'string', 'max:200'],
            'slug' => ['required', 'alpha_dash', 'max:200', Rule::unique('blog_posts')->ignore($post->id)],
            'excerpt' => ['nullable', 'string', 'max:500'],
            'body' => ['required', 'string'],
            'cover_image' => ['nullable', 'url:https', 'max:255'],
            'published_at' => ['nullable', 'date'],
        ]);

        $post->fill($data)->save();
    }
}
