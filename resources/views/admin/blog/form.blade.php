<x-layouts.app :title="$post->exists ? __('Edit post') : __('New post')">
    <x-page-header :title="$post->exists ? __('Edit post') : __('New post')" />

    <form method="POST" action="{{ $post->exists ? route('admin.blog.update', $post) : route('admin.blog.store') }}" class="grid gap-6 lg:grid-cols-3">
        @csrf
        @if ($post->exists) @method('PUT') @endif
        <div class="card space-y-4 p-6 lg:col-span-2">
            <x-field name="title" :label="__('Title')" :value="$post->title" required maxlength="200" />
            <x-field name="excerpt" type="textarea" rows="2" :label="__('Excerpt')" :value="$post->excerpt" maxlength="500" />
            <x-field name="body" type="textarea" rows="18" :label="__('Body (Markdown)')" :value="$post->body" required class="font-mono" :help="__('Use ## for headings, **bold**, - for lists and [text](https://link) for links. HTML is removed for security.')" />
        </div>
        <div class="space-y-6">
            <div class="card space-y-4 p-6">
                <x-field name="slug" :label="__('URL slug')" :value="$post->slug" :help="__('Leave empty to generate from the title.')" maxlength="200" />
                <x-field name="cover_image" type="url" :label="__('Cover image URL (https)')" :value="$post->cover_image" maxlength="255" />
                <x-field name="published_at" type="datetime-local" :label="__('Publish at')" :value="$post->published_at?->format('Y-m-d\TH:i')" :help="__('Empty = draft. A future date schedules the post.')" />
            </div>
            <button class="btn btn-primary w-full">{{ __('Save post') }}</button>
        </div>
    </form>
</x-layouts.app>
