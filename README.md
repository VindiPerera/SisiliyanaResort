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

## Billing and receipts

- Money is taken on the booking page: part or full payment, before arrival, at the desk or after check-out. Payments are never deleted; the owner voids a wrong one with a reason.
- Every receipt and bill has a PDF (to send to the guest) and a narrow page for the receipt printer. Install the printer on the desk computer, choose it in the print window, and set margins to none. For 58 mm paper set `RECEIPT_WIDTH_MM=58` in `.env`.
- Amounts are whole rupees. No tax or service charge is added automatically; add it as a bill line.
- Billing, Expenses and Reports are for the owner and accounts roles.
- After updating: `composer install`, `php artisan migrate`, `npm run build`.

## Day-to-day operations

- **Changes:** open a booking to change its dates, room or numbers, extend or shorten a stay, move rooms, or undo a wrong cancellation, check-in or check-out. Availability is checked each time, and the booking's History shows who did what.
- **Pool:** booked by the hour. Add rates under Manage packages: *per hour* hires the whole pool, *per person per hour* shares it. Opening hours and capacity are in `config/booking.php`.
- **Room calendar:** 14 days per screen. Click a free night to book it; block a room for repairs.
- **Housekeeping:** check-out and room moves mark a room for cleaning.
- **Customers:** one record per mobile number. ID numbers are encrypted with `APP_KEY`, so back that key up; without it they cannot be read.
- **Staff accounts:** the owner adds staff and switches accounts off.
