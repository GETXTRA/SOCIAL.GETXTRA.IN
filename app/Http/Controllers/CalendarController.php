<?php

namespace App\Http\Controllers;

use App\Models\Post;
use App\Support\CurrentWorkspace;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class CalendarController extends Controller
{
    public function index(Request $request, CurrentWorkspace $current): View
    {
        $tz = $current->get()->timezone;
        $month = rescue(fn () => Carbon::createFromFormat('Y-m', (string) $request->query('month'), $tz)->startOfMonth(), null, false)
            ?? now($tz)->startOfMonth();

        // Monday-first grid covering the whole month.
        $gridStart = $month->copy()->startOfWeek(Carbon::MONDAY);
        $gridEnd = $month->copy()->endOfMonth()->endOfWeek(Carbon::SUNDAY);

        $posts = Post::with(['targets.account', 'media'])
            ->where(fn ($q) => $q
                ->whereBetween('scheduled_at', [$gridStart->copy()->utc(), $gridEnd->copy()->utc()])
                ->orWhereBetween('published_at', [$gridStart->copy()->utc(), $gridEnd->copy()->utc()]))
            ->get()
            ->groupBy(fn (Post $p) => ($p->published_at ?? $p->scheduled_at)->copy()->setTimezone($tz)->toDateString());

        $days = [];
        for ($day = $gridStart->copy(); $day->lte($gridEnd); $day->addDay()) {
            $days[] = [
                'date' => $day->toDateString(),
                'number' => $day->day,
                'inMonth' => $day->month === $month->month,
                'isToday' => $day->isSameDay(now($tz)),
                'isPast' => $day->lt(now($tz)->startOfDay()),
                'posts' => ($posts[$day->toDateString()] ?? collect())->sortBy(fn ($p) => $p->published_at ?? $p->scheduled_at)->values(),
            ];
        }

        return view('calendar.index', [
            'month' => $month,
            'days' => $days,
            'tz' => $tz,
            'unscheduled' => Post::where('status', 'draft')->whereNull('scheduled_at')->latest()->limit(20)->get(),
        ]);
    }

    /**
     * Drag and drop: move a post to another day, keeping its time of day.
     */
    public function reschedule(Request $request, Post $post, CurrentWorkspace $current): JsonResponse
    {
        $data = $request->validate(['date' => ['required', 'date_format:Y-m-d']]);
        $tz = $current->get()->timezone;

        if (! $post->isEditable()) {
            return response()->json(['message' => __('Published posts cannot be moved.')], 422);
        }

        $time = $post->scheduled_at?->copy()->setTimezone($tz)->format('H:i') ?? '10:00';
        $when = Carbon::createFromFormat('Y-m-d H:i', $data['date'].' '.$time, $tz)->utc();

        if ($post->status === 'scheduled' && $when->lt(now())) {
            return response()->json(['message' => __('That time has already passed. Pick a later day.')], 422);
        }

        $post->forceFill(['scheduled_at' => $when])->save();

        return response()->json([
            'ok' => true,
            'message' => __('Moved to :date.', ['date' => $when->copy()->setTimezone($tz)->translatedFormat('D d M, H:i')]),
        ]);
    }
}
