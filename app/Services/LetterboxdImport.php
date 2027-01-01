<?php

namespace App\Services;

use App\Enums\TitleType;
use App\Enums\WatchStatus;
use App\Models\Title;
use Illuminate\Support\Facades\File;
use RuntimeException;
use Throwable;
use ZipArchive;

/**
 * One-off import of a Letterboxd export (GFX-008): the zip from letterboxd.com → Settings → Data → Export,
 * or the folder it unpacks to. Reads watched.csv, diary.csv, ratings.csv, reviews.csv and watchlist.csv.
 *
 * Films are matched to TMDB by name and year when TMDB is set up. Nothing the owner already entered is
 * overwritten: rating, review and watched date are only filled where empty, and status only set where blank.
 */
class LetterboxdImport
{
    /** @var array<string, Title> */
    private array $cache = [];

    private array $stats = ['created' => 0, 'updated' => 0, 'unmatched' => 0];

    public function __construct(private Tmdb $tmdb, private TitleImporter $importer) {}

    /** @return array{created: int, updated: int, unmatched: int} */
    public function import(string $path): array
    {
        $dir = $this->folder($path);

        foreach ($this->rows($dir, 'watched.csv') as $r) {
            $this->apply($r, ['status' => WatchStatus::Watched, 'watched_on' => $r['Date'] ?? null]);
        }

        foreach ($this->rows($dir, 'diary.csv') as $r) {
            $this->apply($r, ['status' => WatchStatus::Watched, 'watched_on' => $r['Watched Date'] ?? $r['Date'] ?? null, 'rating' => $r['Rating'] ?? null]);
        }

        foreach ($this->rows($dir, 'ratings.csv') as $r) {
            $this->apply($r, ['status' => WatchStatus::Watched, 'rating' => $r['Rating'] ?? null]);
        }

        foreach ($this->rows($dir, 'reviews.csv') as $r) {
            $this->apply($r, ['status' => WatchStatus::Watched, 'rating' => $r['Rating'] ?? null, 'review' => $r['Review'] ?? null, 'watched_on' => $r['Watched Date'] ?? null]);
        }

        foreach ($this->rows($dir, 'watchlist.csv') as $r) {
            $this->apply($r, ['status' => WatchStatus::Want]);
        }

        return $this->stats;
    }

    private function apply(array $row, array $values): void
    {
        $title = $this->title(trim($row['Name'] ?? ''), ($row['Year'] ?? '') !== '' ? (int) $row['Year'] : null);

        if (! $title) {
            return;
        }

        if ($title->status === null && isset($values['status'])) {
            $title->status = $values['status'];
        }

        // A watchlist entry does not turn a watched film back into "want".
        if ($title->status === WatchStatus::Want && ($values['status'] ?? null) === WatchStatus::Watched) {
            $title->status = WatchStatus::Watched;
        }

        if ($title->rating === null && filled($values['rating'] ?? null)) {
            $title->rating = max(1, min(10, (int) round(((float) $values['rating']) * 2)));
        }

        if (blank($title->review) && filled($values['review'] ?? null)) {
            $title->review = trim($values['review']);
        }

        if (filled($values['watched_on'] ?? null)) {
            $date = substr($values['watched_on'], 0, 10);

            if (! $title->watched_on || $title->watched_on->toDateString() < $date) {
                $title->watched_on = $date;
            }
        }

        if ($title->isDirty()) {
            $title->save();
            $this->stats['updated']++;
        }
    }

    private function title(string $name, ?int $year): ?Title
    {
        if ($name === '') {
            return null;
        }

        $key = mb_strtolower($name).'|'.$year;

        if (isset($this->cache[$key])) {
            return $this->cache[$key];
        }

        $title = Title::films()->whereRaw('lower(title) = ?', [mb_strtolower($name)])->when($year, fn ($q) => $q->where('year', $year))->first();

        if (! $title && $this->tmdb->configured()) {
            try {
                $match = collect($this->tmdb->search(TitleType::Film, $name))
                    ->first(fn (array $r) => ! $year || $r['year'] === null || abs($r['year'] - $year) <= 1);

                if ($match) {
                    $existing = Title::films()->where('tmdb_id', $match['tmdb_id'])->first();
                    $title = $existing ?? $this->importer->import(TitleType::Film, $match['tmdb_id']);
                    $existing ?: $this->stats['created']++;
                }
            } catch (Throwable $e) {
                report($e);
            }
        }

        if (! $title) {
            $title = Title::create(['type' => TitleType::Film, 'title' => $name, 'year' => $year]);
            $this->stats['created']++;

            if ($this->tmdb->configured()) {
                $this->stats['unmatched']++;
            }
        }

        return $this->cache[$key] = $title;
    }

    /** @return iterable<array<string, string>> */
    private function rows(string $dir, string $file): iterable
    {
        $path = $dir.'/'.$file;

        if (! is_file($path)) {
            return;
        }

        $handle = fopen($path, 'r');
        $header = fgetcsv($handle, escape: '');

        if (! $header) {
            return;
        }

        $header = array_map(fn ($h) => trim(preg_replace('/^\xEF\xBB\xBF/', '', $h)), $header);

        while (($line = fgetcsv($handle, escape: '')) !== false) {
            if (count($line) === count($header)) {
                yield array_combine($header, $line);
            }
        }

        fclose($handle);
    }

    private function folder(string $path): string
    {
        if (is_dir($path)) {
            return rtrim($path, '/');
        }

        if (is_file($path) && str_ends_with(strtolower($path), '.zip')) {
            $dir = storage_path('app/letterboxd-'.md5($path.filemtime($path)));
            File::ensureDirectoryExists($dir);
            $zip = new ZipArchive;

            if ($zip->open($path) !== true) {
                throw new RuntimeException("Could not open {$path}.");
            }

            // Only the CSVs at the top of the export are wanted; nothing is written outside $dir.
            foreach (['watched.csv', 'diary.csv', 'ratings.csv', 'reviews.csv', 'watchlist.csv'] as $name) {
                $content = $zip->getFromName($name);

                if ($content !== false) {
                    file_put_contents("{$dir}/{$name}", $content);
                }
            }

            $zip->close();

            return $dir;
        }

        throw new RuntimeException("{$path} is neither a Letterboxd export folder nor its zip.");
    }
}
