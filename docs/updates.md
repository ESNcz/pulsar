# Updates & releases

> 🚧 Partial – releases and the release package work; update check and updater come later.

## Releasing
A release is a git tag `vX.Y.Z` ([semver](https://semver.org): `fix` → patch, new features → minor, breaking → major;
minor while < 1.0). Pushing the tag is all it takes:

```bash
git tag v0.1.0
git push origin v0.1.0
```

(Or on GitHub: Releases → Draft a new release → type a new tag `v0.1.0` → Publish. GitHub has no separate
"create tag" button; publishing creates the tag, which starts the build.)

The **Release** workflow (`.github/workflows/release.yml`) then builds the package and attaches it to the GitHub Release
for that tag – it creates the release, with notes generated from the merged pull requests, if it doesn't exist yet.
`version.txt` in the package is set from the tag (`v0.1.0` → `0.1.0`); in the repository it stays `0.0.0`.

## Release package
- `pulsar-vX.Y.Z.zip` – committed files (minus the `export-ignore` entries in `.gitattributes`: tests, docs,
  AI and CI files), `vendor/` from `composer install --no-dev`, and the built admin assets (`public/build`, Filament
  assets). No `.env`, no uploads. Runs on any PHP 8.5 host, see [Deployment](deployment.md).
- `pulsar-vX.Y.Z.zip.sha256` – its SHA-256 checksum.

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

## Planned
- Daily update check and "Update version" button
- Updater flow: backup → download/verify → symlink switch → migrate → health check → rollback
- Failure alerts via webhook
