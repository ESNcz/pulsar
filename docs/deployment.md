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

## Folder layout
Updating from the admin needs the **release layout** – one folder per version, settings and uploads kept apart:

```
site/
├── current → releases/0.2.0     the live version (a symlink); document root: site/current/public
├── releases/
│   ├── 0.1.0/                   previous versions, kept for rollback (the last 3)
│   └── 0.2.0/
└── shared/                      created on the first request, kept across versions
    ├── .env
    └── storage/                 uploads, logs, backups, update state
```

Pulsar detects the layout by itself (the app folder sits in `releases/`). The host must support symlinks, and the PHP
user must be able to write to `site/`, `site/releases/` and `site/shared/`.

A plain single folder (`.env` and `storage/` inside the app) works too, but can only be updated by hand.

### Hosts with a fixed `public_html`
Never put the site folder *inside* the document root: `.env`, backups and logs would be downloadable. Keep it next
to `public_html` and let only `current/public` be served – either set the document root to
`…/pulsar/current/public` in the hosting panel, or, when the document root is fixed, replace `public_html` with a
symlink:

```
/home/user/web/example.org/
├── pulsar/                              the site folder (current, releases, shared)
└── public_html → pulsar/current/public
```

```bash
cd /home/user/web/example.org
mv public_html public_html.old           # the panel's default files
ln -s pulsar/current/public public_html
```

The web server must follow symlinks (nginx does by default; Apache with `FollowSymLinks` or `SymLinksIfOwnerMatch`).
Some panels recreate `public_html` when the domain is edited – check it afterwards.

### PHP version of the website
The command line and the website can use different PHP versions; hosting panels set it per domain. If the site shows
"PHP 8.5 needed", switch the domain to PHP 8.5.

Some hosts disable PHP's `pcntl_*` functions; the scheduler works without them.

### Hosts that limit PHP to some folders (`open_basedir`)
If the site answers 500 and the web server's error log says `open_basedir restriction in effect`, PHP may only read
the folders listed there (often `public_html`, `private` and `tmp`). Put the site folder inside one of the allowed
folders that is not served, e.g. `private/`, and point `public_html` at it:

```
/home/user/web/example.org/
├── private/pulsar/                      the site folder
└── public_html → private/pulsar/current/public
```

With the installer: `cd /home/user/web/example.org/private`, then run it as usual and give the full path of
`public_html` as the document root.

## Set up a site

### One command (SSH)
Run as the user PHP runs the site as, in the folder that should hold the site (e.g. next to `public_html`). Run as
root, it asks first and then hands the files, the `public_html` link and the cron entry to the owner of that folder
(e.g. `test` for `/home/test/web/example.org`), so PHP can write `.env` and `storage`:

```bash
bash <(curl -fsSL https://github.com/ESNcz/pulsar/releases/latest/download/install.sh)
```

It checks PHP 8.5 and its extensions, downloads the latest release and verifies its checksum, creates the release
layout in `./pulsar`, points the document root at it (asks for the path; the old folder is kept as
`<path>.old-<time>`) and offers to add the scheduler to the crontab. It ends with the link to finish the setup in the
browser – `https://<site>/setup` (database, organisation, admin account); the address is guessed from the document
root path (`…/example.org/public_html`) or asked.

Options: `--dir=`, `--version=`, `--php=`, `--public-html=`, `--cron=yes|no`, `--url=`, and `--cli-setup` to answer the
setup questions in the terminal instead – see the top of [`bin/install.sh`](../bin/install.sh). Every release carries
its `install.sh`.

### By hand
```bash
mkdir -p site/releases && cd site
curl -fLO https://github.com/ESNcz/pulsar/releases/download/v0.2.0/pulsar-v0.2.0.zip   # + .sha256, check it
unzip -q pulsar-v0.2.0.zip -d releases/0.2.0
ln -s releases/0.2.0 current
```

1. Point the web server's document root at `site/current/public` (never the app folder itself).
   `public/.htaccess` handles Apache; on nginx route everything that isn't a file to `public/index.php`.
2. Make `site/` writable by the PHP user (see above).
3. Install: see [Installation](installation.md) (setup wizard at `/setup` or `php artisan pulsar:install` in `site/current`).
4. Add the scheduler – one cron entry, as the PHP user:
   ```
   * * * * * php /path/to/site/current/artisan schedule:run >> /dev/null 2>&1
   ```
   It runs the daily update check and starts updates the admin approved. Settings → Updates warns when it is missing
   and shows the exact path. Use the PHP 8.5 CLI binary (e.g. `php8.5`) and run it as the user PHP runs the site
   as – files the updater creates must stay writable for the site.

`php` in the commands is the PHP 8.5 CLI; on servers with several versions it may be called e.g. `php8.5`.

## Check it
`GET /health` returns `200` with `"status": "ok"` once installed (see [Updates & releases](updates.md#health-check)).

## Updating
See [Updates & releases](updates.md#updating-a-site).
