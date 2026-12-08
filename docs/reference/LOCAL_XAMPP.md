# Local setup on Windows with XAMPP

Verified with PHP 8.2.12, MariaDB 10.4.32, Composer 2.11, Node 26.

## Requirements
`php -v` must show 8.2 or newer. `php -m` must list: pdo_mysql, mbstring, openssl, curl, fileinfo, gd (with WebP), intl, zip.

## Database
Start Apache and MySQL in the XAMPP control panel, then:

```
C:\xampp\mysql\bin\mysql.exe -uroot -e "CREATE DATABASE gorailtravel CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci; CREATE DATABASE gorailtravel_test CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
```

## Install

```
composer install
copy .env.example .env
php artisan key:generate
```

In `.env`, check the `DB_*` values and set `ADMIN_SEED_EMAIL` and `ADMIN_SEED_PASSWORD`.

```
php artisan migrate --seed
php artisan storage:link
php artisan content:images
npm install
npm run build
php artisan serve
```

`content:images` copies the page and tour pictures from the current gorailtravel.com into `storage/app/public/media`. It takes a while and can be run again to fetch anything missed. It must be run **before the old site is switched off**.

Open http://localhost:8000. The admin is at http://localhost:8000/admin.

To send the forms locally, set Google's published reCAPTCHA test keys (or your own) in `RECAPTCHA_SITE_KEY` and `RECAPTCHA_SECRET_KEY`.

## Apache virtual host
In `C:\xampp\apache\conf\extra\httpd-vhosts.conf`:

```
<VirtualHost *:80>
    ServerName gorailtravel.test
    DocumentRoot "C:/code/gorailtravel/public"
    <Directory "C:/code/gorailtravel/public">
        AllowOverride All
        Require all granted
    </Directory>
</VirtualHost>
```

Add `127.0.0.1 gorailtravel.test` to `C:\Windows\System32\drivers\etc\hosts`, set `APP_URL=http://gorailtravel.test`, restart Apache.

## Mail
`MAIL_MAILER=log` writes mail to `storage/logs/laravel.log`.

## Troubleshooting
- "Connection refused": start MySQL in XAMPP.
- Unstyled pages: run `npm run build`.
- 404 on every page but home under Apache: check `AllowOverride All` and `mod_rewrite`.
