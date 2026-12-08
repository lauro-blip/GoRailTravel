# Deployment (shared hosting with SSH)

Credentials are never stored in this repository.

## Layout

```
<domain folder>/
  laravel_app/    git clone of this repository, with its own .env
  public_html/    web root: copy of laravel_app/public plus the index.php below
```

`public_html/index.php` is Laravel's `public/index.php` with its paths pointing at `../laravel_app` and `$app->usePublicPath(__DIR__)` added.

## First install

1. `git clone <repository> laravel_app`
2. Create `laravel_app/.env` from `.env.example`: `APP_ENV`, `APP_DEBUG=false`, `APP_URL`, database settings, `SITE_ALLOW_INDEXING=false`. Then `chmod 600 .env`.
3. `composer install --no-dev --optimize-autoloader`
4. `php artisan key:generate --force`
5. `php artisan migrate --force && php artisan db:seed --force`
6. Run `npm run build` on your computer (the server has no Node) and upload `public/build` to `laravel_app/public/build`.
7. Copy `laravel_app/public/.` into `public_html/`, then write `public_html/index.php`.
8. `ln -s ../laravel_app/storage/app/public public_html/storage` (if missing)
9. `php artisan content:images` (before the old site is switched off)
10. `php artisan admin:create <email>`
11. `php artisan optimize`

Add reCAPTCHA keys (and optionally GoHighLevel values) to `.env`; see FORMS_AND_TRACKING.md and GHL_INTEGRATION.md.

## Updates

`git pull`, `composer install --no-dev -o` (where `proc_open` is disabled add `--no-scripts`, then `php artisan package:discover`), upload the new `public/build`, copy `public/.` to `public_html` (keep its `index.php`), `php artisan migrate --force`, `php artisan optimize`.

For the update that adds the inner pages, also: delete `public_html/robots.txt`, run `php artisan db:seed --class=CatalogueSeeder --force` (fills page blocks without overwriting edits), then `php artisan content:images`.

Never run `migrate:fresh` on a server: it deletes all data.

## Going live on the real domain

Set `SITE_ALLOW_INDEXING=true` and `APP_URL`, and finish `CONTENT_TO_CONFIRM.md` first.
