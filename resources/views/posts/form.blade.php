<x-layouts.app :title="$post->exists ? __('Edit post') : __('New post')">
    <x-page-header :title="$post->exists ? __('Edit post') : __('New post')" />

    @if ($accounts->isEmpty())
        <div class="card mb-6 flex flex-wrap items-center justify-between gap-4 p-5">
            <p class="text-sm">{{ __('Connect a Facebook Page or Instagram account to publish. You can still save drafts.') }}</p>
            <a href="{{ route('accounts.index') }}" class="btn btn-primary">{{ __('Connect accounts') }}</a>
        </div>
    @endif

    <form method="POST" action="{{ $post->exists ? route('posts.update', $post) : route('posts.store') }}"
          x-data="composer({
              kind: @js(old('kind', $post->kind)),
              caption: @js(old('caption', $post->caption ?? '')),
              media: @js($selectedMedia),
              accounts: @js(array_map('intval', $selectedAccounts)),
              platforms: @js($accounts->pluck('platform', 'id')),
              when: @js(old('action', $post->exists ? ($post->status === 'draft' ? 'draft' : 'schedule') : ($post->scheduled_at ? 'schedule' : 'now'))),
              recurrence: @js(old('recurrence', $post->recurrence)),
              libraryUrl: @js(route('media.index')),
              uploadUrl: @js(route('media.store')),
          })" class="grid gap-6 lg:grid-cols-3">
        @csrf
        @if ($post->exists) @method('PUT') @endif

        <div class="space-y-6 lg:col-span-2">
            {{-- Accounts --}}
            <div class="card p-5">
                <h2 class="mb-3 text-sm font-semibold">{{ __('Publish to') }}</h2>
                <div class="flex flex-wrap gap-2">
                    @foreach ($accounts as $account)
                        <label class="cursor-pointer" title="{{ $account->isActive() ? '' : __('Needs reconnecting') }}">
                            <input type="checkbox" name="accounts[]" value="{{ $account->id }}" x-model.number="accounts" class="peer sr-only">
                            <span @class(['flex items-center gap-2 rounded-full border border-slate-200 py-1 pr-3 pl-1 text-sm transition peer-checked:border-brand-500 peer-checked:bg-brand-50 peer-checked:text-brand-700 dark:border-slate-700 dark:peer-checked:bg-brand-500/10 dark:peer-checked:text-brand-300', 'opacity-50' => ! $account->isActive()])>
                                @if ($account->avatar_url)
                                    <img src="{{ $account->avatar_url }}" alt="" class="size-7 rounded-full" referrerpolicy="no-referrer">
                                @else
                                    <span class="flex size-7 items-center justify-center rounded-full bg-slate-100 dark:bg-slate-800"><x-icon :name="$account->platform" class="size-4" /></span>
                                @endif
                                <x-icon :name="$account->platform" class="size-3.5" />
                                {{ $account->displayName() }}
                            </span>
                        </label>
                    @endforeach
                </div>
                @error('accounts') <p class="mt-2 text-xs text-rose-600">{{ $message }}</p> @enderror
            </div>

            {{-- Type --}}
            <div class="card p-5">
                <h2 class="mb-3 text-sm font-semibold">{{ __('Type') }}</h2>
                <div class="grid grid-cols-3 gap-2">
                    @foreach (['post' => [__('Post'), __('Photo, carousel, video or text')], 'reel' => [__('Reel'), __('One vertical video')], 'story' => [__('Story'), __('One photo or video, 24 hours')]] as $value => [$label, $hint])
                        <label class="cursor-pointer">
                            <input type="radio" name="kind" value="{{ $value }}" x-model="kind" class="peer sr-only">
                            <span class="block rounded-xl border border-slate-200 p-3 text-center peer-checked:border-brand-500 peer-checked:bg-brand-50 dark:border-slate-700 dark:peer-checked:bg-brand-500/10">
                                <span class="block text-sm font-semibold">{{ $label }}</span>
                                <span class="hidden text-xs text-slate-500 sm:block">{{ $hint }}</span>
                            </span>
                        </label>
                    @endforeach
                </div>
            </div>

            {{-- Media --}}
            <div class="card p-5">
                <div class="mb-3 flex items-center justify-between">
                    <h2 class="text-sm font-semibold">{{ __('Photos and videos') }} <span class="font-normal text-slate-400" x-text="`${media.length}/10`"></span></h2>
                    <div class="flex gap-2">
                        <label class="btn btn-secondary cursor-pointer !px-3 !py-1.5 text-xs">
                            <span x-show="!uploading">{{ __('Upload') }}</span><span x-cloak x-show="uploading" x-text="progress + '%'"></span>
                            <input type="file" multiple accept="image/jpeg,image/png,image/webp,video/mp4,video/quicktime" class="hidden" @change="uploadFiles($event.target.files); $event.target.value = ''">
                        </label>
                        <button type="button" class="btn btn-secondary !px-3 !py-1.5 text-xs" @click="openLibrary()">{{ __('From library') }}</button>
                    </div>
                </div>
                <template x-for="e in uploadErrors"><p class="mb-2 text-xs text-rose-600" x-text="e"></p></template>
                <div class="grid grid-cols-3 gap-3 sm:grid-cols-5" x-show="media.length">
                    <template x-for="(item, i) in media" :key="item.id">
                        <div class="group relative overflow-hidden rounded-xl border border-slate-200 dark:border-slate-700">
                            <input type="hidden" name="media[]" :value="item.id">
                            <img x-show="item.type === 'image'" :src="item.url" class="aspect-square w-full object-cover" alt="">
                            <video x-show="item.type === 'video'" :src="item.url" preload="metadata" muted class="aspect-square w-full bg-black object-cover"></video>
                            <span class="absolute top-1 left-1 rounded bg-black/60 px-1.5 text-[10px] text-white" x-text="i + 1"></span>
                            <div class="absolute inset-x-0 bottom-0 flex justify-between bg-black/50 p-1 text-white">
                                <button type="button" @click="move(i, -1)" :disabled="i === 0" class="px-1 disabled:opacity-30" aria-label="{{ __('Move left') }}">‹</button>
                                <button type="button" @click="media.splice(i, 1)" class="px-1" aria-label="{{ __('Remove') }}"><x-icon name="x" class="size-3.5" /></button>
                                <button type="button" @click="move(i, 1)" :disabled="i === media.length - 1" class="px-1 disabled:opacity-30" aria-label="{{ __('Move right') }}">›</button>
                            </div>
                        </div>
                    </template>
                </div>
                <p x-show="!media.length" class="text-sm text-slate-500">{{ __('No media. Text-only posts work on Facebook only.') }}</p>
            </div>

            {{-- Caption --}}
            <div class="card space-y-4 p-5">
                <div>
                    <div class="mb-1.5 flex items-center justify-between">
                        <label for="caption" class="label !mb-0">{{ __('Caption') }}</label>
                        <span class="text-xs" :class="captionTooLong ? 'text-rose-600' : 'text-slate-400'">
                            <span x-text="caption.length"></span><span x-show="hasInstagram">/2200</span> · <span x-text="hashtags"></span><span x-show="hasInstagram">/30</span> #
                        </span>
                    </div>
                    <textarea id="caption" name="caption" x-model="caption" rows="7" class="input" placeholder="{{ __('Write your caption… Hindi, English or Hinglish') }}"></textarea>
                </div>
                <div x-show="kind !== 'story'">
                    <x-field name="first_comment" type="textarea" rows="2" :label="__('First comment (optional)')" :value="$post->first_comment" :help="__('Posted right after publishing. Handy for hashtags.')" />
                </div>
                <div x-show="kind === 'post' && media.length === 0">
                    <x-field name="link" type="url" :label="__('Link (Facebook only)')" :value="$post->link" placeholder="https://" />
                </div>
            </div>
        </div>

        {{-- Schedule --}}
        <div class="space-y-6">
            <div class="card space-y-4 p-5 lg:sticky lg:top-24">
                <h2 class="text-sm font-semibold">{{ __('When') }}</h2>
                <div class="grid grid-cols-3 gap-2 text-sm">
                    @foreach (['now' => __('Now'), 'schedule' => __('Schedule'), 'draft' => __('Draft')] as $value => $label)
                        <label class="cursor-pointer">
                            <input type="radio" name="action" value="{{ $value }}" x-model="when" class="peer sr-only">
                            <span class="block rounded-lg border border-slate-200 py-2 text-center peer-checked:border-brand-500 peer-checked:bg-brand-50 peer-checked:font-semibold dark:border-slate-700 dark:peer-checked:bg-brand-500/10">{{ $label }}</span>
                        </label>
                    @endforeach
                </div>
                <div x-show="when !== 'now'">
                    <x-field name="scheduled_at" type="datetime-local" :label="__('Date and time')" :value="$scheduledLocal" :help="__('Time zone: :tz', ['tz' => $tz])" />
                </div>
                <div x-show="when !== 'now'">
                    <label class="label" for="recurrence">{{ __('Repeat') }}</label>
                    <select id="recurrence" name="recurrence" x-model="recurrence" class="input">
                        @foreach (['none' => __('Does not repeat'), 'daily' => __('Every day'), 'weekly' => __('Every week'), 'monthly' => __('Every month')] as $value => $label)
                            <option value="{{ $value }}">{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <input type="hidden" name="recurrence" value="none" x-bind:disabled="when !== 'now'">
                <div x-show="when !== 'now' && recurrence !== 'none'">
                    <x-field name="recurrence_until" type="date" :label="__('Repeat until (optional)')" :value="$post->recurrence_until?->format('Y-m-d')" />
                </div>

                <ul class="space-y-1 text-xs text-amber-700 dark:text-amber-400" x-show="warnings.length">
                    <template x-for="w in warnings"><li x-text="'• ' + w"></li></template>
                </ul>

                <button class="btn btn-primary w-full" x-text="when === 'now' ? @js(__('Publish now')) : (when === 'schedule' ? @js(__('Schedule')) : @js(__('Save draft')))"></button>
                @if ($post->exists)
                    <a href="{{ route('posts.show', $post) }}" class="btn btn-ghost w-full">{{ __('Cancel') }}</a>
                @endif
            </div>
        </div>

        {{-- Library picker --}}
        <div x-cloak x-show="library.open" class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/60 p-4" @keydown.escape.window="library.open = false">
            <div class="card flex max-h-[85vh] w-full max-w-3xl flex-col" @click.outside="library.open = false">
                <div class="flex items-center justify-between border-b border-slate-200 p-4 dark:border-slate-800">
                    <h3 class="font-semibold">{{ __('Media library') }}</h3>
                    <button type="button" @click="library.open = false"><x-icon name="x" /></button>
                </div>
                <div class="grid flex-1 grid-cols-3 gap-3 overflow-y-auto p-4 sm:grid-cols-5">
                    <template x-for="item in library.items" :key="item.id">
                        <button type="button" @click="toggle(item)" class="relative overflow-hidden rounded-xl border-2" :class="selected(item) ? 'border-brand-500' : 'border-transparent'">
                            <img x-show="item.type === 'image'" :src="item.url" loading="lazy" class="aspect-square w-full object-cover" alt="">
                            <video x-show="item.type === 'video'" :src="item.url" preload="metadata" muted class="aspect-square w-full bg-black object-cover"></video>
                            <span x-show="selected(item)" class="absolute top-1 right-1 rounded-full bg-brand-600 p-0.5 text-white"><x-icon name="check" class="size-3.5" /></span>
                        </button>
                    </template>
                    <p x-show="!library.items.length" class="col-span-full py-10 text-center text-sm text-slate-500">{{ __('The library is empty. Use Upload.') }}</p>
                </div>
                <div class="border-t border-slate-200 p-4 text-right dark:border-slate-800">
                    <button type="button" class="btn btn-primary" @click="library.open = false">{{ __('Done') }}</button>
                </div>
            </div>
        </div>
    </form>
</x-layouts.app>
