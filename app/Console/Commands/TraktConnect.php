<?php

namespace App\Console\Commands;

use App\Services\Trakt;
use Illuminate\Console\Command;

/** Connects the owner's Trakt account once, with Trakt's device login (a code typed in at trakt.tv/activate). */
class TraktConnect extends Command
{
    protected $signature = 'trakt:connect {--disconnect : Forget the stored Trakt login}';

    protected $description = 'Connect (or disconnect) the Trakt account used for the watch-history sync';

    public function handle(Trakt $trakt): int
    {
        if ($this->option('disconnect')) {
            $trakt->disconnect();
            $this->info('Trakt disconnected.');

            return self::SUCCESS;
        }

        if (! $trakt->configured()) {
            $this->error('Set TRAKT_CLIENT_ID and TRAKT_CLIENT_SECRET in .env first.');

            return self::FAILURE;
        }

        $device = $trakt->startDeviceLogin();
        $this->line("Open <info>{$device['verification_url']}</info> and enter the code <info>{$device['user_code']}</info>");

        $deadline = now()->addSeconds($device['expires_in']);

        while (now()->lt($deadline)) {
            sleep(max(1, (int) $device['interval']));

            if ($trakt->pollDeviceLogin($device['device_code'])) {
                $this->info('Trakt connected. The sync runs hourly; run php artisan trakt:sync to start it now.');

                return self::SUCCESS;
            }
        }

        $this->error('The code ran out. Run the command again.');

        return self::FAILURE;
    }
}
