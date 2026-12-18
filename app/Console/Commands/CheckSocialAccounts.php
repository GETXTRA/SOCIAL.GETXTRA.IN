<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Notifications\SystemNotification;
use App\Services\Meta\AccountConnector;
use Illuminate\Console\Command;

class CheckSocialAccounts extends Command
{
    protected $signature = 'socialxtra:check-accounts';

    protected $description = 'Verify Facebook and Instagram access tokens and flag accounts that need reconnecting';

    public function handle(AccountConnector $connector): int
    {
        $broken = $connector->checkTokens();

        if ($broken > 0) {
            User::where('is_super_admin', true)->each(fn (User $u) => $u->notify(new SystemNotification(
                trans_choice('{1} :count account needs reconnecting|[2,*] :count accounts need reconnecting', $broken, ['count' => $broken]),
                __('Meta stopped accepting the access token. Open Accounts and click Connect again.'),
                route('accounts.index'),
            )));
        }

        $this->info("Checked accounts; {$broken} need reconnecting.");

        return self::SUCCESS;
    }
}
