<?php

namespace App\Console\Commands;

use App\Services\Publishing\PostScheduler;
use Illuminate\Console\Command;

class PublishDuePosts extends Command
{
    protected $signature = 'socialxtra:publish-due';

    protected $description = 'Queue scheduled posts whose publish time has arrived';

    public function handle(PostScheduler $scheduler): int
    {
        $count = $scheduler->dispatchDue();

        if ($count > 0) {
            $this->info("Started {$count} post(s).");
        }

        return self::SUCCESS;
    }
}
