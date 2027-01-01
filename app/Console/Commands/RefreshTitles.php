<?php

namespace App\Console\Commands;

use App\Models\Title;
use App\Services\TitleImporter;
use App\Services\Tmdb;
use Illuminate\Console\Command;
use Throwable;

/** Refreshes every title's TMDB details and posters (new seasons, better posters). Runs weekly. */
class RefreshTitles extends Command
{
    protected $signature = 'titles:refresh {--older-than=7 : Only titles last synced more than this many days ago}';

    protected $description = 'Refresh film and series details from TMDB';

    public function handle(Tmdb $tmdb, TitleImporter $importer): int
    {
        if (! $tmdb->configured()) {
            $this->warn('TMDB_API_KEY is not set; nothing refreshed.');

            return self::SUCCESS;
        }

        $titles = Title::query()
            ->whereNotNull('tmdb_id')
            ->where(fn ($q) => $q->whereNull('tmdb_synced_at')->orWhere('tmdb_synced_at', '<', now()->subDays((int) $this->option('older-than'))))
            ->get();

        foreach ($titles as $title) {
            try {
                $importer->import($title->type, $title->tmdb_id);
            } catch (Throwable $e) {
                report($e);
                $this->warn("{$title->title}: {$e->getMessage()}");
            }
        }

        $this->info("Refreshed {$titles->count()} titles.");

        return self::SUCCESS;
    }
}
