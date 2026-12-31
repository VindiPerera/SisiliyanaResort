# Sisiliyana Stone Resort

Website and management portal. Laravel 13, Inertia with React, Tailwind CSS, MariaDB/MySQL.

See `docs/build-brief.md` (requirements), `docs/plan.md` (plan and open questions) and `design/` (screens).

## Run locally (Windows, XAMPP)

The project uses its own database instance on port 3307, separate from XAMPP's databases.

```powershell
powershell -ExecutionPolicy Bypass -File scripts\db-start.ps1   # terminal 1, keep open
php artisan serve                                               # terminal 2
npm run dev                                                     # terminal 3
```

First time on a new machine:

```powershell
C:\xampp\mysql\bin\mysql_install_db.exe --datadir="$env:LOCALAPPDATA\sisiliyana-db" --port=3307
# start the database, then create `sisiliyana` and `sisiliyana_test`
composer install; npm install
Copy-Item .env.example .env; php artisan key:generate; php artisan migrate --seed
```

## Staff panel

```powershell
php artisan migrate
php artisan db:seed            # rooms, packages and the admin account (see database/seeders/AdminSeeder.php)
php artisan staff:create       # asks for name, email, role and password
```

Sign in at `/admin/login`.

- Customers do not book on the website. They call or WhatsApp, and staff enter the booking.
- Owners add, edit and delete rooms, day-out, wedding and special packages, and gallery photos.
- Uploaded photos are saved in `public/images/uploads` (not in git): **back this folder up** on the server.
- Menu and FAQ text are still in `config/content.php` (run `php artisan config:clear` after editing).

## Checks

```powershell
php artisan test
npm run typecheck
npm run build
```
