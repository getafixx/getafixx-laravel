<?php

namespace App\Console\Commands;

use App\Services\Trakt;
use App\Services\TraktSync;
use Illuminate\Console\Command;

class TraktSyncCommand extends Command
{
    protected $signature = 'trakt:sync';

    protected $description = 'Bring new Trakt watch history and "watching now" into films and TV';

    public function handle(Trakt $trakt, TraktSync $sync): int
    {
        if (! $trakt->connected()) {
            $this->line('Trakt is not connected; nothing to do.');

            return self::SUCCESS;
        }

        $stats = $sync->run();
        $this->info("Trakt sync: {$stats['created']} new, {$stats['updated']} updated, {$stats['skipped']} skipped.");

        return self::SUCCESS;
    }
}
