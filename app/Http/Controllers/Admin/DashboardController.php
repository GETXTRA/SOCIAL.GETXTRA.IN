<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ContactMessage;
use App\Models\DataDeletionRequest;
use App\Models\User;
use App\Models\Workspace;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(): View
    {
        $since = now()->subDays(29)->startOfDay();

        $signups = User::where('created_at', '>=', $since)
            ->get(['created_at'])
            ->groupBy(fn (User $u) => $u->created_at->toDateString())
            ->map->count();

        $series = collect(range(0, 29))->map(function (int $i) use ($since, $signups) {
            $date = $since->copy()->addDays($i)->toDateString();

            return ['date' => Carbon::parse($date)->format('d M'), 'count' => (int) ($signups[$date] ?? 0)];
        });

        return view('admin.dashboard', [
            'stats' => [
                'users' => User::count(),
                'workspaces' => Workspace::count(),
                'trialing' => Workspace::where('subscription_status', 'trialing')->where('trial_ends_at', '>', now())->count(),
                'paying' => Workspace::where('subscription_status', 'active')->count(),
                'new_messages' => ContactMessage::where('status', 'new')->count(),
                'pending_deletions' => DataDeletionRequest::where('status', 'pending')->count(),
                'failed_jobs' => DB::table('failed_jobs')->count(),
            ],
            'series' => $series,
            'maxSignups' => max(1, $series->max('count')),
            'recentUsers' => User::latest()->limit(8)->get(),
        ]);
    }
}
