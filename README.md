# Darul Uloom Hidayatul Islam — Laravel API

Laravel 12 + Sanctum + MySQL backend for the public website and the admin panel.

* `GET  /api/public/*` — cached, read-only data for the website (home, courses, gallery, events, magazine, introductions, donate)
* `POST /api/public/{contact,donations,admissions}` — website forms (rate-limited, honeypot spam protection)
* `/api/admin/*` — admin panel API (Sanctum bearer token)

Requirements: PHP 8.2+ with `gd` (WebP support), `fileinfo`, `pdo_mysql`, `mbstring`; MySQL 5.7+/MariaDB 10.3+; Composer 2.

## Run locally

```bash
composer install
cp .env.example .env            # set DB_* (or DB_CONNECTION=sqlite for a quick try)
php artisan key:generate
php artisan migrate --seed       # creates tables + leaflet content + admin login (printed)
php artisan storage:link
php artisan serve                # http://127.0.0.1:8000
```

For local development set `APP_URL=http://127.0.0.1:8000`, `FRONTEND_URL=http://localhost:5173`, `ADMIN_URL=http://localhost:5174`.

Run the tests: `php artisan test` (or `vendor/bin/phpunit`).

## Deploy on cPanel

1. **Upload** this folder to e.g. `~/darul-uloom-backend` (outside `public_html` is best).
2. **Point the backend subdomain's document root** to `~/darul-uloom-backend/public` (cPanel → Domains). Never point it at the project root — `.env` would be downloadable.
3. In cPanel **Terminal**:
   ```bash
   cd ~/darul-uloom-backend
   composer install --no-dev --optimize-autoloader
   cp .env.example .env && nano .env      # fill APP_URL, FRONTEND_URL, ADMIN_URL, DB_*, ADMIN_EMAIL, ADMIN_PASSWORD
   php artisan key:generate
   php artisan migrate --seed --force
   php artisan storage:link
   php artisan config:cache && php artisan route:cache
   ```
4. Check: `php artisan tinker --execute="dump(config('cors.allowed_origins'));"` must list your two live domains.
5. Open `https://backend.YOURDOMAIN/api/public/home` — you should see JSON.

Notes
* After editing `.env` always run `php artisan config:clear && php artisan config:cache`.
* `storage:link` must be run **on the server** (a link created on your PC points to a path that doesn't exist on the server). If your host blocks symlinks, create the folder `public/storage` and set `PUBLIC_DISK_ROOT` to its absolute path, then run `php artisan migrate:fresh --seed --force` (or copy `storage/app/public/*` into it).
* Uploaded files live in `storage/app/public`. Back this folder up together with the database. It ships with an `.htaccess` that blocks scripts from running there.
* PHP upload limits: set `upload_max_filesize` and `post_max_size` to at least `32M` (cPanel → MultiPHP INI Editor). The admin panel uploads gallery photos 4 at a time and shrinks large phone photos before upload.
* Re-running `php artisan db:seed --force` is safe: it only fills empty tables and never overwrites your edits.
