<?php

namespace App\Console\Commands;

use App\Services\LetterboxdImport;
use Illuminate\Console\Command;

class LetterboxdImportCommand extends Command
{
    protected $signature = 'letterboxd:import {path : The Letterboxd export zip, or the folder it unpacks to}';

    protected $description = 'Import films, ratings, reviews and the watchlist from a Letterboxd export';

    public function handle(LetterboxdImport $import): int
    {
        $stats = $import->import($this->argument('path'));
        $this->info("Letterboxd: {$stats['created']} new films, {$stats['updated']} updated.");

        if ($stats['unmatched']) {
            $this->warn("{$stats['unmatched']} films were not found on TMDB and were added by name only.");
        }

        return self::SUCCESS;
    }
}
