# getafixx.com

The owner's personal site: favourite films and series and what is on now (TMDB + Trakt), SoundCloud music
(likes via Zapier, own mixes via RSS) and a blog. Laravel 12 + SQLite, Filament 4 admin at `/admin`.
Plan and status: `docs/tickets.md`. Going live: `docs/deploy.md`.

## SoundCloud likes webhook (Zapier)

1. Zapier trigger: **SoundCloud → New Track I Like**
2. Zapier action 1: **Instagram for Business → Create Photo Post** (posts the track artwork + caption to Instagram)
3. Zapier action 2: **Webhooks by Zapier → POST** to `https://getafixx.com/webhooks/soundcloud-track`
   - Header: `X-Webhook-Secret: <same value as SOUNDCLOUD_WEBHOOK_SECRET in .env>`
   - JSON body:
     ```json
     {
       "title": "{{track_title}}",
       "artwork_url": "{{artwork_url}}",
       "track_url": "{{permalink_url}}"
     }
     ```
4. That saves a `Track` row, which shows up on `/` and `/music` automatically — nothing to redeploy or re-run.

## Local setup

```bash
composer install
npm install && npm run build
cp .env.example .env
php artisan key:generate
touch database/database.sqlite
php artisan migrate
php artisan storage:link
php artisan getafixx:user you@example.com      # the one admin login
php artisan serve
```

Site: http://localhost:8000, admin: http://localhost:8000/admin.

Tests: `php artisan test` (no test reaches TMDB, Trakt or SoundCloud). Before every commit: `./format-code.sh`.

## Keys and commands

| What | .env | Command |
|---|---|---|
| Film/TV details and posters | `TMDB_API_KEY` (themoviedb.org/settings/api; v3 key or v4 token) | `titles:refresh` (weekly) |
| Trakt watch history | `TRAKT_CLIENT_ID`, `TRAKT_CLIENT_SECRET` (trakt.tv/oauth/applications) | `trakt:connect` once, `trakt:sync` (hourly) |
| Own SoundCloud mixes | `SOUNDCLOUD_RSS_URL` | `soundcloud:import-uploads` (hourly) |
| SoundCloud likes | `SOUNDCLOUD_WEBHOOK_SECRET` | Zapier posts to `/webhooks/soundcloud-track` |
| Letterboxd history | | `letterboxd:import <export.zip>` |

The scheduled commands need `php artisan schedule:run` every minute (cron on the server).

## Brand colours

Site colours are the `:root` tokens at the top of `resources/css/site.css` (#333333 background, #F9A617 orange);
the admin uses the same orange (`app/Providers/Filament/AdminPanelProvider.php`).

## Security note

This repo was first scaffolded and pushed with a GitHub personal access token pasted into a chat session.
If that token has not been revoked yet, revoke it (GitHub → Settings → Developer settings → Fine-grained tokens).
