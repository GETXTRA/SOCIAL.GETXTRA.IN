<x-layouts.app :title="__('Media library')">
    <x-page-header :title="__('Media library')" :subtitle="__('Images are converted to JPEG and resized to 1440px wide. Videos: MP4 or MOV.')" />

    <div x-data="uploader('{{ route('media.store') }}')" class="space-y-6">
        <label @dragover.prevent="over = true" @dragleave.prevent="over = false" @drop.prevent="over = false; upload($event.dataTransfer.files)"
               class="card flex cursor-pointer flex-col items-center justify-center gap-2 border-2 border-dashed p-10 text-center transition"
               :class="over ? 'border-brand-500 bg-brand-50 dark:bg-brand-500/10' : ''">
            <x-icon name="photo" class="size-8 text-brand-600" />
            <span class="font-medium" x-show="!busy">{{ __('Drop photos or videos here, or tap to choose') }}</span>
            <span class="font-medium" x-cloak x-show="busy">{{ __('Uploading…') }} <span x-text="progress + '%'"></span></span>
            <span class="text-xs text-slate-500">{{ __('Server upload limit: :size per file', ['size' => $uploadLimit]) }}</span>
            <input type="file" multiple accept="image/jpeg,image/png,image/webp,video/mp4,video/quicktime" class="hidden" @change="upload($event.target.files)">
        </label>
        <template x-for="e in errors"><p class="text-sm text-rose-600" x-text="e"></p></template>
    </div>

    <div class="mt-6 mb-4 flex gap-2 text-sm">
        @foreach (['' => __('All'), 'image' => __('Images'), 'video' => __('Videos')] as $type => $label)
            <a href="{{ route('media.index', array_filter(['type' => $type])) }}" @class(['rounded-lg px-3 py-1.5', 'bg-brand-50 font-medium text-brand-700 dark:bg-brand-500/10 dark:text-brand-300' => request('type', '') === $type, 'text-slate-500 hover:bg-slate-100 dark:hover:bg-slate-800' => request('type', '') !== $type])>{{ $label }}</a>
        @endforeach
    </div>

    @if ($media->isEmpty())
        <div class="card p-10 text-center text-sm text-slate-500">{{ __('No files yet.') }}</div>
    @else
        <div class="grid grid-cols-2 gap-4 sm:grid-cols-3 md:grid-cols-4 xl:grid-cols-6">
            @foreach ($media as $item)
                <div class="card group relative overflow-hidden">
                    @if ($item->isImage())
                        <img src="{{ route('media.preview', $item) }}" alt="" loading="lazy" class="aspect-square w-full object-cover">
                    @else
                        <video src="{{ route('media.preview', $item) }}" preload="metadata" muted class="aspect-square w-full bg-black object-cover"></video>
                        <span class="badge absolute top-2 left-2 bg-black/60 text-white"><x-icon name="play" class="size-3" /> {{ __('Video') }}</span>
                    @endif
                    <div class="p-2 text-xs">
                        <p class="truncate font-medium" title="{{ $item->original_name }}">{{ $item->original_name }}</p>
                        <p class="text-slate-500">{{ $item->humanSize() }}@if ($item->width) · {{ $item->width }}×{{ $item->height }}@endif</p>
                    </div>
                    <form method="POST" action="{{ route('media.destroy', $item) }}" class="absolute top-2 right-2 opacity-100 sm:opacity-0 sm:group-hover:opacity-100" onsubmit="return confirm(@js(__('Delete this file?')))">
                        @csrf @method('DELETE')
                        <button class="rounded-lg bg-white/90 p-1.5 text-rose-600 shadow dark:bg-slate-900/90" title="{{ __('Delete') }}"><x-icon name="trash" class="size-4" /></button>
                    </form>
                </div>
            @endforeach
        </div>
        <div class="mt-6">{{ $media->links() }}</div>
    @endif
</x-layouts.app>
