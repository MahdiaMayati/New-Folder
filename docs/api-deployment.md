# Mobile API deployment notes

This document covers operational requirements for the Flutter-facing Laravel API (`/api/v1`), especially file URLs and JSON responses.

## Environment

- **`APP_URL`**: Must be the public base URL of the application (scheme + host, no trailing slash), for example `https://api.example.com`. It is used when generating absolute URLs for uploaded assets (profile images, order attachments, proofs). If it is wrong, clients will receive broken links even though files exist on disk.
- **`FILESYSTEM_DISK`**: Order attachments and artisan uploads use the default disk configured here. For production, set this to `public` (or another disk that is web-reachable and correctly configured in `config/filesystems.php`). Ensure the disk’s `url` / `APP_URL` alignment matches how you serve files.
- **`php artisan storage:link`**: Required when using the `public` disk so `storage/app/public` is exposed at `/storage`. Run once per deployment (or ensure your container image / deploy script creates the symlink). Without it, attachment URLs under `/storage/...` return 404.

## Sanctum / API

- Issue personal access tokens via existing auth routes; token abilities are unchanged by the API envelope work.
- API routes are prefixed as configured in `bootstrap/app.php` (typically `/api` + version prefix in `routes/api.php`).

## Consistent JSON errors

API clients should expect error bodies shaped as:

```json
{
  "message": "Human-readable summary.",
  "data": null,
  "errors": null
}
```

Validation failures use the same envelope with `errors` set to Laravel’s field map. Success responses include `message` and `data` (and `meta` when paginated).
