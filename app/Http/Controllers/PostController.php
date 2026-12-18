<?php

namespace App\Http\Controllers;

use App\Models\Media;
use App\Models\Post;
use App\Models\SocialAccount;
use App\Services\Publishing\PostRules;
use App\Services\Publishing\PostScheduler;
use App\Support\CurrentWorkspace;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class PostController extends Controller
{
    public const STATUSES = ['draft', 'scheduled', 'publishing', 'published', 'partial', 'failed'];

    public function index(Request $request): View
    {
        $status = $request->query('status');
        $account = $request->query('account');

        return view('posts.index', [
            'posts' => Post::with(['targets.account', 'media'])
                ->when(in_array($status, self::STATUSES, true), fn ($q) => $q->where('status', $status))
                ->when($account, fn ($q) => $q->whereHas('targets', fn ($t) => $t->where('social_account_id', $account)))
                ->orderByRaw('COALESCE(published_at, scheduled_at, created_at) DESC')
                ->paginate(20)
                ->withQueryString(),
            'accounts' => SocialAccount::orderBy('name')->get(),
            'status' => $status,
            'account' => $account,
            'counts' => Post::selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status'),
        ]);
    }

    public function create(Request $request, CurrentWorkspace $current): View
    {
        $post = new Post(['kind' => 'post', 'recurrence' => 'none']);

        if ($date = $request->query('date')) {
            $post->scheduled_at = rescue(fn () => Carbon::parse($date.' 10:00', $current->get()->timezone)->utc(), null, false);
        }

        return $this->form($post, $current);
    }

    public function store(Request $request, CurrentWorkspace $current, PostRules $rules, PostScheduler $scheduler): RedirectResponse
    {
        $post = new Post(['workspace_id' => $current->id(), 'user_id' => $request->user()->id]);

        return $this->save($request, $post, $current, $rules, $scheduler);
    }

    public function show(Post $post, CurrentWorkspace $current): View
    {
        return view('posts.show', [
            'post' => $post->load(['targets.account', 'media']),
            'tz' => $current->get()->timezone,
        ]);
    }

    public function edit(Post $post, CurrentWorkspace $current): View|RedirectResponse
    {
        if (! $post->isEditable()) {
            return redirect()->route('posts.show', $post)->withErrors(['post' => __('Only drafts and scheduled posts can be edited.')]);
        }

        return $this->form($post->load(['media', 'targets']), $current);
    }

    public function update(Request $request, Post $post, CurrentWorkspace $current, PostRules $rules, PostScheduler $scheduler): RedirectResponse
    {
        abort_unless($post->isEditable(), 403, __('Only drafts and scheduled posts can be edited.'));

        return $this->save($request, $post, $current, $rules, $scheduler);
    }

    public function destroy(Post $post): RedirectResponse
    {
        abort_if($post->status === 'publishing', 403, __('This post is being published right now.'));

        $post->delete();

        return redirect()->route('posts.index')->with('status', $post->status === 'published' || $post->status === 'partial'
            ? __('Removed from SocialXTRA. The post stays live on Facebook/Instagram.')
            : __('Post deleted.'));
    }

    public function retry(Post $post, PostScheduler $scheduler): RedirectResponse
    {
        $count = $scheduler->retry($post);

        return back()->with('status', $count > 0
            ? trans_choice('{1} Retrying :count account.|[2,*] Retrying :count accounts.', $count, ['count' => $count])
            : __('Nothing to retry.'));
    }

    public function duplicate(Post $post): RedirectResponse
    {
        $copy = DB::transaction(function () use ($post) {
            $copy = $post->replicate(['status', 'scheduled_at', 'published_at', 'parent_id']);
            $copy->forceFill(['status' => 'draft', 'workspace_id' => $post->workspace_id, 'user_id' => auth()->id()])->save();
            $copy->media()->sync($post->media->mapWithKeys(fn ($m) => [$m->id => ['position' => $m->pivot->position]])->all());
            foreach ($post->targets as $t) {
                $copy->targets()->create(['social_account_id' => $t->social_account_id]);
            }

            return $copy;
        });

        return redirect()->route('posts.edit', $copy)->with('status', __('Copy created as a draft.'));
    }

    private function form(Post $post, CurrentWorkspace $current): View
    {
        $tz = $current->get()->timezone;

        return view('posts.form', [
            'post' => $post,
            'accounts' => SocialAccount::orderBy('platform')->orderBy('name')->get(),
            'selectedAccounts' => old('accounts', $post->exists ? $post->targets->pluck('social_account_id')->all() : []),
            'selectedMedia' => collect(old('media', $post->exists ? $post->media->pluck('id')->all() : []))
                ->map(fn ($id) => Media::find($id))->filter()->map(fn ($m) => MediaController::toJson($m))->values(),
            'scheduledLocal' => old('scheduled_at', $post->scheduled_at?->copy()->setTimezone($tz)->format('Y-m-d\TH:i')),
            'tz' => $tz,
        ]);
    }

    private function save(Request $request, Post $post, CurrentWorkspace $current, PostRules $rules, PostScheduler $scheduler): RedirectResponse
    {
        $tz = $current->get()->timezone;

        $data = $request->validate([
            'action' => ['required', Rule::in(['draft', 'schedule', 'now'])],
            'kind' => ['required', Rule::in(Post::KINDS)],
            'accounts' => ['array', Rule::requiredIf($request->input('action') !== 'draft')],
            'accounts.*' => ['integer', Rule::exists('social_accounts', 'id')->where('workspace_id', $current->id())],
            'media' => ['array', 'max:'.PostRules::MAX_ITEMS],
            'media.*' => ['integer', Rule::exists('media', 'id')->where('workspace_id', $current->id())],
            'caption' => ['nullable', 'string', 'max:'.PostRules::FB_TEXT_MAX],
            'first_comment' => ['nullable', 'string', 'max:2200'],
            'link' => ['nullable', 'url:https,http', 'max:2048'],
            'scheduled_at' => ['nullable', 'date_format:Y-m-d\TH:i', Rule::requiredIf($request->input('action') === 'schedule')],
            'recurrence' => ['required', Rule::in(Post::RECURRENCES)],
            'recurrence_until' => ['nullable', 'date', 'after:today'],
        ], [
            'accounts.required' => __('Choose at least one account.'),
        ]);

        $scheduledAt = filled($data['scheduled_at'] ?? null) ? Carbon::createFromFormat('Y-m-d\TH:i', $data['scheduled_at'], $tz)->utc() : null;

        if ($data['action'] === 'schedule' && $scheduledAt->lt(now()->subMinute())) {
            throw ValidationException::withMessages(['scheduled_at' => __('Pick a time in the future, or use Publish now.')]);
        }

        $accountIds = array_values(array_unique(array_map('intval', $data['accounts'] ?? [])));
        $mediaIds = array_values(array_unique(array_map('intval', $data['media'] ?? [])));
        $accounts = SocialAccount::whereIn('id', $accountIds)->get();
        $media = Media::whereIn('id', $mediaIds)->get()->sortBy(fn ($m) => array_search($m->id, $mediaIds))->values();

        if ($data['action'] !== 'draft') {
            if ($inactive = $accounts->first(fn ($a) => ! $a->isActive())) {
                throw ValidationException::withMessages(['accounts' => __(':account needs reconnecting before you can publish to it.', ['account' => $inactive->displayName()])]);
            }

            $problems = $rules->check($data['kind'], $data['caption'] ?? null, $media, $accounts, $data['link'] ?? null);
            if ($problems) {
                throw ValidationException::withMessages(['post' => $problems]);
            }
        }

        DB::transaction(function () use ($post, $data, $scheduledAt, $accountIds, $mediaIds) {
            $post->fill([
                'kind' => $data['kind'],
                'caption' => $data['caption'] ?? null,
                'first_comment' => $data['first_comment'] ?? null,
                'link' => $data['link'] ?? null,
                'recurrence' => $data['recurrence'],
                'recurrence_until' => $data['recurrence'] === 'none' ? null : ($data['recurrence_until'] ?? null),
            ]);
            $post->status = $data['action'] === 'draft' ? 'draft' : 'scheduled';
            $post->scheduled_at = $data['action'] === 'now' ? now() : $scheduledAt;
            $post->save();

            $post->media()->sync(collect($mediaIds)->mapWithKeys(fn ($id, $i) => [$id => ['position' => $i]])->all());

            $post->targets()->whereNotIn('social_account_id', $accountIds ?: [0])->delete();
            foreach ($accountIds as $id) {
                $post->targets()->firstOrCreate(['social_account_id' => $id]);
            }
        });

        if ($data['action'] === 'now') {
            $scheduler->start($post);

            return redirect()->route('posts.show', $post)->with('status', __('Publishing… this page updates when it’s done.'));
        }

        return redirect()->route($data['action'] === 'draft' ? 'posts.index' : 'calendar.index', $data['action'] === 'draft' ? ['status' => 'draft'] : ['month' => $post->scheduled_at->copy()->setTimezone($current->get()->timezone)->format('Y-m')])
            ->with('status', $data['action'] === 'draft' ? __('Draft saved.') : __('Scheduled for :time.', ['time' => $post->scheduled_at->copy()->setTimezone($current->get()->timezone)->translatedFormat('d M Y, H:i')]));
    }
}
