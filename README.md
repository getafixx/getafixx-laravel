# getafixx.com

My own corner of the web: the films and series I love, what I'm watching at the moment, my mixes and the
tracks I like on SoundCloud, and the odd blog post. Think Letterboxd and Serializd rolled into one, plus music
and writing, all on my own site.

It's Laravel 12 with SQLite, and I run it from a Filament admin at `/admin`. The plan and where each bit stands
are in `docs/tickets.md`, and how it goes live is in `docs/deploy.md`.

## What's on the site

- **Films and TV** – my top films and top series in my own order, what I'm watching now, what I've watched
  lately, with my ratings and a few words on each. Details and posters come from TMDB, and Trakt keeps
  "watching now" up to date without me touching it.
- **Music** – my own mixes straight from my SoundCloud feed, with the full tracklists, plus every track I like
  on SoundCloud.
- **Blog** – posts with a cover picture, categories and tags, plus an RSS feed.

## Tracks I like on SoundCloud (Zapier)

Every track I like on SoundCloud goes to Instagram and to the site, through one Zap:

1. Trigger: **SoundCloud → New Track I Like**
2. Action 1: **Instagram for Business → Create Photo Post** (artwork and caption)
3. Action 2: **Webhooks by Zapier → POST** to `https://getafixx.com/webhooks/soundcloud-track`
   - Header: `X-Webhook-Secret: <the SOUNDCLOUD_WEBHOOK_SECRET from .env>`
   - JSON body:
     ```json
     {
       "title": "{{track_title}}",
       "artwork_url": "{{artwork_url}}",
       "track_url": "{{permalink_url}}"
     }
     ```

The track then turns up on the homepage and on `/music` by itself.

## Running it locally

```bash
composer install
npm install && npm run build
cp .env.example .env
php artisan key:generate
touch database/database.sqlite
php artisan migrate
php artisan storage:link
php artisan getafixx:user you@example.com      # my admin login (there's only one)
php artisan serve
```

The site is then at http://localhost:8000 and the admin at http://localhost:8000/admin.

Tests: `php artisan test` (none of them call TMDB, Trakt or SoundCloud for real). I run `./format-code.sh`
before every commit.

## Keys and commands

| What | In .env | Command |
|---|---|---|
| Film and TV details, posters | `TMDB_API_KEY` (themoviedb.org/settings/api, key or read access token) | `titles:refresh` (weekly) |
| What I've watched on Trakt | `TRAKT_CLIENT_ID`, `TRAKT_CLIENT_SECRET` (trakt.tv/oauth/applications) | `trakt:connect` once, then `trakt:sync` (hourly) |
| My own mixes | `SOUNDCLOUD_RSS_URL` | `soundcloud:import-uploads` (hourly) |
| Tracks I like | `SOUNDCLOUD_WEBHOOK_SECRET` | Zapier posts to `/webhooks/soundcloud-track` |
| My Letterboxd history | | `letterboxd:import <export.zip>` |

The hourly and weekly jobs need `php artisan schedule:run` every minute in cron on the server.

## Colours

The site's colours are at the top of `resources/css/site.css`: #333333 for the background and my orange,
#F9A617. The admin uses the same orange (`app/Providers/Filament/AdminPanelProvider.php`).
