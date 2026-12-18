<?php

namespace App\Http\Controllers;

use App\Models\MetaConnection;
use App\Models\SocialAccount;
use App\Services\Meta\AccountConnector;
use App\Services\Meta\Graph;
use App\Services\Meta\GraphException;
use App\Support\Audit;
use App\Support\CurrentWorkspace;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class AccountController extends Controller
{
    public function index(Graph $graph): View
    {
        return view('accounts.index', [
            'accounts' => SocialAccount::with('connection')->orderBy('platform')->orderBy('name')->get(),
            'connections' => MetaConnection::withCount('accounts')->get(),
            'configured' => $graph->isConfigured(),
            'redirectUri' => route('accounts.callback'),
        ]);
    }

    public function connect(Request $request, Graph $graph, AccountConnector $connector): RedirectResponse
    {
        if (! $graph->isConfigured()) {
            return redirect()->route('accounts.index')->withErrors(['meta' => __('Add your Meta App ID and App Secret in App settings first.')]);
        }

        $state = Str::random(40);
        $request->session()->put('meta_oauth_state', $state);

        return redirect()->away($connector->loginUrl($state));
    }

    public function callback(Request $request, AccountConnector $connector, CurrentWorkspace $current): RedirectResponse
    {
        $expected = $request->session()->pull('meta_oauth_state');

        if (! $expected || ! hash_equals($expected, (string) $request->query('state'))) {
            return redirect()->route('accounts.index')->withErrors(['meta' => __('The Facebook login could not be verified. Please try again.')]);
        }

        if ($request->filled('error')) {
            return redirect()->route('accounts.index')->withErrors(['meta' => __('Facebook login was cancelled: :reason', ['reason' => $request->query('error_description', $request->query('error'))])]);
        }

        try {
            $result = $connector->connectWithCode($current->get(), (string) $request->query('code'));
        } catch (GraphException $e) {
            return redirect()->route('accounts.index')->withErrors(['meta' => __('Meta returned an error: :error', ['error' => $e->getMessage()])]);
        }

        if ($result['accounts'] === 0) {
            return redirect()->route('accounts.index')->withErrors(['meta' => __('No Facebook Pages were shared. Connect again and select at least one Page (and its Instagram account).')]);
        }

        return redirect()->route('accounts.index')->with('status', trans_choice('{1} Connected :count account.|[2,*] Connected :count accounts.', $result['accounts'], ['count' => $result['accounts']]));
    }

    public function sync(MetaConnection $connection, AccountConnector $connector): RedirectResponse
    {
        try {
            $count = $connector->sync($connection);
        } catch (GraphException $e) {
            if ($e->isAuthError()) {
                $connection->accounts()->update(['status' => 'needs_reconnect', 'last_error' => $e->getMessage()]);
            }

            return back()->withErrors(['meta' => __('Refresh failed: :error. Click Connect to log in again.', ['error' => $e->getMessage()])]);
        }

        return back()->with('status', trans_choice('{0} No accounts found.|{1} Refreshed :count account.|[2,*] Refreshed :count accounts.', $count, ['count' => $count]));
    }

    public function destroy(SocialAccount $account): RedirectResponse
    {
        $connectionId = $account->meta_connection_id;
        $name = $account->displayName();

        // Scheduled posts for this account lose this target (cascade).
        $account->delete();

        if ($connectionId && SocialAccount::where('meta_connection_id', $connectionId)->doesntExist()) {
            MetaConnection::whereKey($connectionId)->delete();
        }

        Audit::log('accounts.disconnected', null, ['account' => $name]);

        return back()->with('status', __(':name disconnected and its access token deleted.', ['name' => $name]));
    }
}
