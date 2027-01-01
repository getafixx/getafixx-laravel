# Deploying getafixx.com (GFX-013)

Target: **getafixx.com** on the owner's Linode (ssh `nts-server`, the same server and deploy pipeline as Fixxtime,
see `~/code/getafixx/fixxtime/docs/deploy.md`). **Nothing here has been run on the server.** Every step marked
OWNER changes the server or an account and needs the owner's OK first.

## 1. Findings (read-only, 2027-01-01)

- getafixx.com is behind Cloudflare and already answers 200 with a one-page placeholder ("Getafixx.com - Aural
  Bliss"): `/var/www/getafixx.com/public/index.html` plus one logo SVG (16 KB), nginx root
  `/var/www/getafixx.com/public`, no `releases/`, `shared/` or `deploy.conf` yet. So the site exists in nginx but is
  not set up as a Laravel site.
- `ops/deploy/targets.conf` in notthatspicy_l12 has `fixxtime` but no getafixx.com line.
- `ops/deploy/deploy` always runs `npm run build` and needs `public/build`: this app now builds its site CSS with
  Vite (`resources/css/site.css`), so it fits. Filament's own assets are committed in `public/css|js|fonts/filament`.
- `nts-deploy` links `storage` to `shared/storage` and creates `public/storage`, so posters (`storage/app/public/posters`)
  and blog images survive deploys.

## 2. What the app needs on the server

`shared/.env` (edit by hand after add-site.sh; keep nothing else from the local `.env`):

```
APP_NAME=getafixx
APP_ENV=production
APP_DEBUG=false
APP_URL=https://getafixx.com
APP_KEY=base64:...            # php artisan key:generate --show on your machine; never the local key
DB_CONNECTION=sqlite
DB_DATABASE=/var/www/getafixx.com/shared/database/database.sqlite
SESSION_DRIVER=file
SESSION_SECURE_COOKIE=true
CACHE_STORE=file
SOUNDCLOUD_WEBHOOK_SECRET=... # a long random string; the same value goes in the Zapier webhook header
SOUNDCLOUD_RSS_URL=https://feeds.soundcloud.com/users/soundcloud:users:26000/sounds.rss
TMDB_API_KEY=...              # from themoviedb.org/settings/api
TRAKT_CLIENT_ID=...           # from trakt.tv/oauth/applications
TRAKT_CLIENT_SECRET=...
```

Scheduler: add-site.sh writes the `schedule:run` cron line. It runs `trakt:sync` and `soundcloud:import-uploads`
hourly and `titles:refresh` weekly.

Unlike Fixxtime this is a public site: **no** no-bots snippet. Search engines are welcome; `robots.txt` disallows
`/admin`, and the admin is login-only (one owner, no sign-up).

## 3. Run order

1. **OWNER:** add `getafixx  nts-server  getafixx.com  ~/code/getafixx/getafixx-laravel  main` to
   `ops/deploy/targets.conf` in notthatspicy_l12 (or say so and a lane opens that PR).
2. **OWNER (server write):** keep a copy of the placeholder, then
   `sudo bash /root/server/add-site.sh getafixx.com laravel --sqlite --https-only`. Check first that it leaves the
   existing certificate and `www` redirect as they are; the site is live, so plan a few minutes where it may answer 503.
3. **OWNER (server write):** `shared/.env` as in section 2.
4. **OWNER:** deploy key: `ssh nts-server nts-deploy getafixx.com key`, add it at GitHub getafixx/getafixx-laravel →
   Settings → Deploy keys (read only), set `REPO=git@github.com:getafixx/getafixx-laravel.git` in
   `/var/www/getafixx.com/deploy.conf`.
5. **Lane (after OK):** `ops/deploy/deploy getafixx`.
6. **OWNER:** first login, typed on the server (the password never goes in chat):
   `ssh -t nts-server 'cd /var/www/getafixx.com/current && php artisan getafixx:user <email>'`.
7. **OWNER:** connect Trakt once: `ssh -t nts-server 'cd /var/www/getafixx.com/current && php artisan trakt:connect'`
   (enter the code shown at trakt.tv/activate).
8. **Lane:** `php artisan soundcloud:import-uploads` once on the server, then checks: `/`, `/films`, `/tv`, `/music`,
   `/blog`, `/blog/feed`, `/sitemap.xml` answer 200; `/admin` redirects to `/admin/login`; the admin pages load their
   CSS and JS; a poster added in the admin shows on the site (storage link).
9. **OWNER:** Zapier: point the "Webhooks by Zapier" step at `https://getafixx.com/webhooks/soundcloud-track` with
   header `X-Webhook-Secret` = the value in `shared/.env`.
10. **OWNER decides:** a daily off-site copy of the SQLite file (as planned for Fixxtime: `VACUUM INTO` snapshot,
    rclone to a Drive folder of your choice). The nightly server archive already includes the file.

Rollback: `ops/deploy/deploy getafixx rollback`. To go back to the placeholder, put the saved `index.html` back as
the nginx root.

## 4. Optional imports after go-live

- Letterboxd: export at letterboxd.com → Settings → Data, copy the zip up, then
  `php artisan letterboxd:import /path/to/export.zip`.
- Local data: anything added locally can be copied up once by replacing the server's SQLite file before the first
  real use (ask a lane; it needs the owner's OK as a server write).
