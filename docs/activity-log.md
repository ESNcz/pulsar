# Activity log

Settings → **Activity log** lists who changed what and when. Read only; nobody can edit or delete entries in the
admin. Built on [`spatie/laravel-activitylog`](https://spatie.be/docs/laravel-activitylog) (v5), stored in the
`activity_log` table (part of every database backup).

## What is logged

| Event | Logged for |
|---|---|
| Created, Updated, Deleted | pages, partners, partner categories, media (name, title, alt, description, caption, folder), media folders, settings (e.g. SEO) |
| Signed in, Signed out, Failed sign-in | `/admin` (failed: the username tried and the IP – never the password) |
| Pulsar update | approved or cancelled in Settings → Updates; finished, rolled back or failed (with its update log) |
| Installed | the setup (`/setup` or `pulsar:install`) |

- **Updated** keeps the changed fields with their old and new values (*View* shows them side by side). `created_at`
  and `updated_at` are left out, and so are changes of the order alone (drag and drop).
- Values longer than 300 characters (page content, long texts) are saved as `[1,234 characters]`, so the log does not
  hold copies of whole pages.
- **By** is the admin's username, `system` for the scheduler and CLI (updates, commands), `guest` for failed sign-ins.
- Deleted items keep their name in the log.
- Links between partners and categories (adding a partner to a category) are not logged.
- If writing a log entry fails, signing in, updates and the setup still go on; the error goes to `storage/logs`.

## Retention
Entries older than 365 days are removed daily by the scheduler (`php artisan activitylog:clean`); the number of days is
`clean_after_days` in `config/activitylog.php`.

## For developers
- Models log through `App\Models\Concerns\RecordsActivity` (fillable attributes, only changed ones, nothing for
  `sort`-only changes); override `getActivitylogOptions()` for a different set (see `App\Models\Media`).
- `App\Models\Activity` adds `properties.by` and `properties.subject_name` and shortens long values. The package's
  causer columns stay empty: the `.env` admin is not a database record (Keycloak users may fill them later).
- Custom entries: `activity()->event('…')->withProperties([...])->log('Description');`
