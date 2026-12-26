# Updates & releases

## Releasing
A release is a git tag `vX.Y.Z` ([semver](https://semver.org): `fix` → patch, new features → minor, breaking → major;
minor while < 1.0).

Before tagging, run `composer audit`: the package contains the libraries from `composer.lock`, so update any with a
known security problem first (`composer update <package> --with-dependencies`). Then pushing the tag is all it takes:

```bash
git tag v0.1.0
git push origin v0.1.0
```

(Or on GitHub: Releases → Draft a new release → type a new tag `v0.1.0` → Publish. GitHub has no separate
"create tag" button; publishing creates the tag, which starts the build.)

Sites are only offered the **latest release** as GitHub defines it: releases marked *pre-release* (or drafts) are
ignored, so a pre-release can be tried on a test site by hand before it reaches everyone.

The **Release** workflow (`.github/workflows/release.yml`) then builds the package and attaches it to the GitHub Release
for that tag – it creates the release, with notes generated from the merged pull requests, if it doesn't exist yet.
`version.txt` in the package is set from the tag (`v0.1.0` → `0.1.0`); in the repository it stays `0.0.0`.

## Release package
- `pulsar-vX.Y.Z.zip` – committed files (minus the `export-ignore` entries in `.gitattributes`: tests, docs,
  AI and CI files), `vendor/` from `composer install --no-dev`, and the built admin assets (`public/build`, Filament
  assets). No `.env`, no uploads. Runs on any PHP 8.5 host, see [Deployment](deployment.md).
- `pulsar-vX.Y.Z.zip.sha256` – its SHA-256 checksum.
- `install.sh` – the one-command installer (`bin/install.sh`, see [Deployment](deployment.md#one-command-ssh)).

Download and unpack on a server (the repository must be public, or use an authenticated download):

```bash
VERSION=v0.1.0
curl -fLO https://github.com/ESNcz/pulsar/releases/download/$VERSION/pulsar-$VERSION.zip
curl -fLO https://github.com/ESNcz/pulsar/releases/download/$VERSION/pulsar-$VERSION.zip.sha256
sha256sum -c pulsar-$VERSION.zip.sha256          # macOS: shasum -a 256 -c …
unzip -q pulsar-$VERSION.zip -d pulsar
```

The build is `bin/build-release <version> [output-dir]` (needs PHP 8.5, Composer, Node + npm, zip); run it locally
to test a package, e.g. `bin/build-release v0.0.0-test` → `dist/`.

## Health check

`GET /health` returns JSON, without a session or cookies, and is never cached:

```json
{"version": "1.2.0", "organisation_code": "CZ", "last_update": "2026-12-19T10:00:00+00:00", "status": "ok"}
```

| Field | Source |
|---|---|
| `version` | `version.txt` (set from the release tag) |
| `organisation_code` | `ESN_ORGANISATION_CODE` |
| `last_update` | Time of install (later: of the last update), kept in `storage/app/private/pulsar/last-update`; `null` if unknown |
| `status` | `ok` (HTTP 200); `not_installed` or `error` (HTTP 503 – database unreachable, details only in the log) |

The updater checks it after switching versions; it can also be used for uptime monitoring.

## Updating a site
Needs the [release layout](deployment.md#folder-layout) and the scheduler cron entry.

**Check** – the scheduler asks GitHub once a day (at a time derived from the site URL, so sites on one server don't
ask at once); Settings → Updates → **Check for updates** asks right away. Nothing is installed by a check.

**Approve** – when a newer release exists, Settings → Updates shows its release notes and an **Update to X** button.
Its dialog lists what will happen; **Approve update** only records the approval (`request.json`), and it can be
cancelled until it starts. Within a minute the scheduler runs `php artisan pulsar:update --approved` in the CLI –
no web time limits. While the update waits or runs, the page asks `/admin/settings/updates/progress` every 3 seconds and reloads
itself when the update moves on (also loading the new release's scripts); the short maintenance during the switch is
ignored.

Over SSH, `php artisan pulsar:update` (in `site/current`) does the same after asking for confirmation.

**Steps**

| # | Step | On failure |
|---|---|---|
| 1 | **Backup** – all tables to `storage/app/private/backups/<version>-<time>.jsonl.gz` (plain PHP, no `mysqldump`/`pg_dump`; the last 3 are kept) | nothing changed |
| 2 | **Download** – package + `.sha256` from the GitHub Release, SHA-256 verified, unpacked to `releases/<version>`, `public/storage` linked | nothing changed, unpacked folder removed |
| 3 | **Switch** – maintenance mode on, `current` → new release (one atomic rename) | rollback |
| 4 | **Migrate** – `php artisan migrate` of the new release, maintenance mode off | rollback |
| 5 | **Health** – `php artisan pulsar:health` of the new release, then `GET <APP_URL>/health` must report the new version (waits up to 150 s; if the server cannot reach its own URL, this part is skipped with a warning) | rollback |

**Rollback**: maintenance mode on, `current` back to the previous release, the database restored from the backup by
the previous release (`pulsar:backup-restore`: its own `migrate:fresh`, then the rows), maintenance mode off, the
broken release folder removed (except its forwarding `public/index.php`, see below). Content edited while the update ran is lost in that case. If the rollback itself fails,
the site stays in maintenance mode and the log says which commands to run.

After a successful update, releases beyond the last 3 are removed. Right after the switch, PHP may still hold the old
release in its caches; `public/index.php` notices that `current` points elsewhere and passes the request on.

The web server's PHP (PHP-FPM) can keep such a cached path for hours, also to a release that was removed – deleting
the folder would then fail every request with "Failed opening required …/public_html/index.php" (HTTP 500) until PHP
is restarted. So a removed release keeps only `releases/<version>/public/index.php`, a stub that forwards to `current`
(`App\Updates\RetiredRelease`); stubs are deleted after 30 days. A scheduled task (every minute) puts the stub back for
versions the update logs show the site updated from but whose folder an older updater (before 0.3.2) deleted outright.
If a site still shows that error, restarting PHP-FPM (or switching the domain's PHP version off and on in the hosting
panel) clears the caches.

**Logs** – every run writes `storage/logs/updates/<time>-<from>-to-<to>.log` (each step and command output).
Settings → Updates → *History* lists the last 20 runs (succeeded, rolled back or failed, with the reason) and shows
each log; failures also go to `storage/logs/laravel.log`.

**Files** (`storage/app/private/pulsar/updates/`): `check.json` (last check), `request.json` (approved update),
`status.json` (current or last run), `history.json`, `heartbeat` (last scheduler run), `update.lock`.

### Commands
| Command | |
|---|---|
| `pulsar:update-check` | ask GitHub for a newer release (daily, scheduler) |
| `pulsar:update` | update now, after confirmation; `--approved` runs only an update approved in the admin (scheduler, every minute) |
| `pulsar:health` | health as JSON, exit code 1 unless `ok` |
| `pulsar:backup` | database backup now |
| `pulsar:backup-restore <file>` | replace the whole database with a backup (asks first; `--force` doesn't) |

Updating from the admin starts with the release that contains the updater (the one after `v0.1.0`); a `v0.1.0`
site is replaced by a fresh install in the release layout.
