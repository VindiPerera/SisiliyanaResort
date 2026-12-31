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
Copy-Item .env.example .env; php artisan key:generate; php artisan migrate
```

## Adding prices and changing text

Edit `config/content.php`. Replace `'price' => null` with a number such as `'price' => 12500`, then run `php artisan config:clear`.

## Checks

```powershell
php artisan test
npm run typecheck
npm run build
```
