<?php

namespace App\Console\Commands;

use App\Services\PushDispatcher;
use Illuminate\Console\Command;

class PushDispatch extends Command
{
    protected $signature = 'push:dispatch';

    protected $description = 'Send queued web-push notifications (run every minute by the scheduler)';

    public function handle(PushDispatcher $push): int
    {
        $n = $push->tick();
        $this->info("Sent $n notification(s).");

        return self::SUCCESS;
    }
}
