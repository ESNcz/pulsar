# Deployment

Pulsar is a plain Laravel app: it runs on any host with PHP 8.5 and MariaDB or PostgreSQL (shared hosting, a VPS,
with or without a control panel). Nothing in it depends on a particular hosting setup.

## Get a release
Each [GitHub Release](https://github.com/ESNcz/pulsar/releases) has a ready-to-run package and its checksum
(download commands: [Updates & releases](updates.md#release-package)):

- `pulsar-vX.Y.Z.zip` – the app with production Composer dependencies (`vendor/`) and built admin assets.
  No `.env`, no uploads, no tests or docs. Composer and Node are not needed on the server.
- `pulsar-vX.Y.Z.zip.sha256` – check the download: `sha256sum -c pulsar-vX.Y.Z.zip.sha256`
  (macOS: `shasum -a 256 -c …`).

## Set up a site
1. Unpack the zip into the site's folder.
2. Point the web server's document root at the `public/` folder (never the app folder itself).
   `public/.htaccess` handles Apache; on nginx route everything that isn't a file to `public/index.php`.
3. Make `storage/`, `bootstrap/cache/` and `.env` writable by the PHP user.
4. Install: see [Installation](installation.md) (setup wizard at `/setup` or `php artisan pulsar:install`).

`php` in the commands is the PHP 8.5 CLI; on servers with several versions it may be called e.g. `php8.5`.

## Check it
`GET /health` returns `200` with `"status": "ok"` once installed (see [Updates & releases](updates.md#health-check)).

## Planned
- Updating from the admin (see [Updates & releases](updates.md#planned)); the daily update check will need the
  Laravel scheduler, i.e. one cron entry: `* * * * * php /path/to/pulsar/artisan schedule:run`
