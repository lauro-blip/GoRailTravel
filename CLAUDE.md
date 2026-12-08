# Go Rail Travel rebuild

Laravel 12 replacement for the WordPress site at gorailtravel.com. PHP 8.2, MariaDB (XAMPP), Blade, Tailwind v4, Alpine. No Filament, React or Vue.

## Rules (owner decisions)
- Match the previous site's design; build every page type.
- Keep the same URLs, with trailing slashes. Every public URL is a row in `url_paths`.
- Never show unverified claims (discounts, counts, reviews, offers, statistics). Use the `verified`/`visible` helpers on the models.
- Never invent business facts. Open items: `docs/reference/CONTENT_TO_CONFIRM.md`.
- `GHL_*` and other secrets live only in `.env`.

## Commands
- `php artisan migrate:fresh --seed` rebuilds the local database (destroys local data)
- `php artisan test` uses the `gorailtravel_test` database
- `npm run build`

## Where things are
- Audit and plan: `docs/reference/AUDIT_AND_PLAN.md`
- Imported content: `database/data/*.json`, loaded by `CatalogueSeeder`
- Design tokens: `resources/css/app.css`
