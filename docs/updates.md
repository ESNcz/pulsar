# Updates & releases

> 🚧 Partial – release-please is set up; release zip, update check and updater come later.

## Versioning (release-please)
- Every push to `main` runs `.github/workflows/release-please.yml`.
- release-please reads Conventional Commits since the last release and keeps one open **release PR**
  that bumps `version.txt`, updates `CHANGELOG.md` and `.release-please-manifest.json`.
- Merging the release PR creates the git tag (`v0.2.0`) and the GitHub Release.
- Bumps: `fix:` → patch, `feat:` → minor, `feat!:` / `BREAKING CHANGE:` → minor while < 1.0, major after.
  `chore:`, `docs:`, `refactor:`, `test:`, `ci:` don't trigger a release and are hidden from the changelog.
- `version.txt` is the app's version source (shown by `/health`).
- Config: `release-please-config.json` (release type `simple`), state: `.release-please-manifest.json`.

### GitHub setting required
Repository (or `ESNcz` organization) → Settings → Actions → General →
**Allow GitHub Actions to create and approve pull requests** must be enabled, otherwise release-please cannot open the release PR.

## Planned
- Release zip (vendor + assets) + SHA-256 built in CI
- Daily update check and "Update version" button
- Updater flow: backup → download/verify → symlink switch → migrate → health check → rollback
- Failure alerts via webhook
