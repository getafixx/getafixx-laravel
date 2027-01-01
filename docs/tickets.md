# getafixx.com tickets

getafixx.com is the owner's personal site: favourite films and TV series, what they are watching now,
SoundCloud music, and a blog. Laravel 12 + SQLite, Filament 4 admin for the owner only (same setup as Fixxtime).
Each ticket gets its own branch (`feature/GFX-nnn-short-text`) and a PR to `main`.

Owner decisions 2027-01-01: film/TV details from TMDB, plus a Trakt sync so "watching now" updates itself;
music shows SoundCloud likes (existing Zapier webhook) and the owner's own uploads (RSS); admin in Filament;
films/TV first, then music, then blog.

## Part 1: base

| Ticket | What | Estimate | Status |
|---|---|---|---|
| GFX-001 | Setup: Filament 4 panel at /admin, one owner login (no sign-up), getafixx colours (#333333 / #F9A617), tests folder (Pest/PHPUnit), Pint + format-code.sh, commit composer.lock | 2 h | Done (PR #1), 2027-01-01 |
| GFX-002 | Public layout: header/nav (Films, TV, Music, Blog), footer, homepage shows a bit of everything (top 5 films, top 5 series, watching now, latest tracks, latest posts) | 2 h | Done 2027-01-01: shared layout (x-site-layout), public/css/site.css, nav shows each section once its route exists, homepage sections added per ticket |

## Part 2: films and TV

| Ticket | What | Estimate | Status |
|---|---|---|---|
| GFX-003 | `titles` table (type film/series, TMDB id, title, year, poster, backdrop, overview, genres, runtime/seasons) + TMDB client (API key in .env, cached, posters stored locally) | 3 h | Done 2027-01-01: Title model + TitleType enum, App\\Services\\Tmdb (v3 key or v4 token), TitleImporter keeps posters on the public disk, weekly titles:refresh |
| GFX-004 | Admin: search TMDB and add with one click; status (watching / watched / want to watch / dropped), my rating (half stars), short review, date watched; for series current season/episode | 3 h | Done 2027-01-01 (PR with GFX-005): Films & TV in the admin, add from TMDB (search picker) or by hand without a key, status/rating/review/dates/season+episode, show-on-site toggle, Refresh from TMDB |
| GFX-005 | Top favourites: separate ordered lists for films and series, drag to reorder in the admin | 2 h | Done 2027-01-01: Favourite star action per row, tabs Top films / Top series are drag-to-reorder, ranks close gaps on removal |
| GFX-006 | Public pages: /films and /tv (top favourites, watching now, recently watched, all), one page per title with poster, review and rating | 3 h | Done 2027-01-01: /films and /tv (top list, watching now, recently watched, all with status filter), /films/{slug} and /tv/{slug} with backdrop, review, rating; homepage shows watching now + top 5 films and series |
| GFX-007 | Trakt sync: connect the owner's Trakt account (OAuth), hourly import of watch history and "watching now" into `titles`, matched by TMDB id; manual edits win | 3–4 h | Done 2027-01-01: TRAKT_CLIENT_ID/SECRET in .env, then php artisan trakt:connect once (device code at trakt.tv/activate); trakt:sync hourly + 'Sync from Trakt' button; films → watched, series → watching with S/E; dropped, ratings, reviews, favourites never touched; tokens encrypted in settings |
| GFX-008 | Optional one-off import of a Letterboxd CSV export (films, ratings, reviews) | 1–2 h | Done 2027-01-01: php artisan letterboxd:import <export.zip or folder> (watched, diary, ratings, reviews, watchlist); matched on TMDB by name+year; only fills empty fields |

## Part 3: music

| Ticket | What | Estimate | Status |
|---|---|---|---|
| GFX-009 | Tracks get a source (like / upload) and SoundCloud URL is unique; Zapier likes webhook keeps working; hourly RSS import of the owner's own uploads (feed URL in .env) | 2 h | Done 2027-01-01: tracks get source like/upload, soundcloud_id, description (tracklist), duration, hidden, pinned; soundcloud:import-uploads hourly from SOUNDCLOUD_RSS_URL (users:26000); webhook retries update instead of duplicating |
| GFX-010 | Admin for tracks (hide, pin, edit); public /music with SoundCloud embeds, filter likes / my uploads | 2 h | Done 2027-01-01: Music in the admin (pin, hide, edit, add by hand, filter); /music with SoundCloud players for the latest 3 mixes + tracklists, all tracks filterable My mixes / Liked; pinned first, hidden left out (homepage too) |

## Part 4: blog

| Ticket | What | Estimate | Status |
|---|---|---|---|
| GFX-011 | Posts + categories as in Not That Spicy (title, slug, excerpt, cover image, body, published_at, draft/published), rich editor in Filament, old slugs redirect | 3 h | Done 2027-01-01: Post + PostCategory + PostSlugRedirect (301 on rename, 410 on delete); Blog in the admin: rich editor with images, cover, category (create inline), tags, draft/published/scheduled, SEO fields; body sanitised on output |
| GFX-012 | Public /blog list and post pages, RSS feed of posts, OpenGraph tags | 2 h | Done 2027-01-01: /blog (paginated), /blog/category/{slug}, /blog/tag/{tag}, /blog/{slug} (owner sees drafts as Preview, noindex), 301/410 for old addresses, /blog/feed RSS, OpenGraph + canonical; homepage latest 3 posts; /sitemap.xml + robots.txt |

## Part 5: live

| Ticket | What | Estimate | Status |
|---|---|---|---|
| GFX-013 | Put it live on the Linode server (like Fixxtime FT-007): nginx, HTTPS, deploy script, nightly DB backup to Drive, scheduler cron for Trakt/RSS | 2–3 h | Prepared 2027-01-01 (docs/deploy.md), nothing run on the server: getafixx.com today is a static placeholder on nts-server; site CSS now built with Vite so ops/deploy/deploy fits; steps 1-4, 6, 7, 9 need the owner (targets.conf line, add-site.sh, shared/.env, deploy key, first login, trakt:connect, Zapier URL) |

## Part 6: local setup

| Ticket | What | Estimate | Status |
|---|---|---|---|
| GFX-014 | Sail (port 8092, own image, 8 PHP workers, a scheduler container for the hourly imports) and https://getafixx.test through the shared Caddy proxy in ~/code/dev-proxy, next to Not That Spicy, Fixxtime and Madman or Genius | 1 h | Done 2027-01-01, owner's choice (.test, Sail, shared proxy) |

