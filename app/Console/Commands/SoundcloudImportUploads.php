<?php

namespace App\Console\Commands;

use App\Services\SoundcloudFeed;
use Illuminate\Console\Command;

class SoundcloudImportUploads extends Command
{
    protected $signature = 'soundcloud:import-uploads';

    protected $description = "Import the owner's own SoundCloud uploads from the RSS feed";

    public function handle(SoundcloudFeed $feed): int
    {
        if (! $feed->configured()) {
            $this->line('SOUNDCLOUD_RSS_URL is not set; nothing to do.');

            return self::SUCCESS;
        }

        $stats = $feed->import();
        $this->info("SoundCloud uploads: {$stats['created']} new, {$stats['updated']} updated.");

        return self::SUCCESS;
    }
}
