# Sisiliyana: implementation plan

Sources: `docs/build-brief.md`, `design/` (52 screens), content plan PDF. Brief and screens win over the content plan.

## Stack

Laravel 13, PHP 8.3 (XAMPP), Inertia 3 with React 19 and TypeScript, Tailwind CSS 4, Vite, Pest.
(Changed 31 Dec 2026 at the owner's request: React replaces Blade, Livewire and Alpine.)
Database: MariaDB 10.4 (XAMPP binaries, own data folder on port 3307, see README). Tests run against a real `sisiliyana_test` database, not SQLite, because locking behaves differently there.

## Architecture

- Two guards: `staff` (table `users`) and `customer` (table `guests`, password empty for guest checkout). Separate login pages, sessions and password resets.
- Roles: one `role` enum per staff user, checked with policies and gates. No permission package.
- Business rules live in `app/Actions` and `app/Services`. Controllers stay thin, so the website and portal share one booking path.
- Money is stored as integer cents (LKR). Prices are copied onto bookings, so later price edits do not change old bills.
- Unknown values are empty in the database and shown as the design's `[rate]`, `[price]`, `[time]`. An item with no price cannot be booked online; it offers "Call to book".
- Seeders hold structure and the design's sample names only. A separate `DemoSeeder` (local only, refuses to run in production) adds obviously fake prices so booking flows can be tried.
- Page transitions use the View Transitions API through Inertia (under 400ms, off under reduced motion). Browsers without support change page normally.
- Click tracking: a small script sends `tel:` and `wa.me` clicks with page and service to `contact_clicks`; shown in Reports.

## Database schema

All tables have `id` and timestamps. FK = `*_id`.

**People and access**
- `users`: name, email (unique), password, role, is_active, invited_at, last_login_at
- `guests`: name, mobile, email, password?, google_id?, email_verified_at?, id_number (encrypted), preferences, tag
- `guest_documents`: guest_id, path (private disk), uploaded_by
- `activity_logs`: user_id, action, subject_type, subject_id, changes (json)

**Rooms**
- `room_types`: slug, name, summary, description, bed_setup, max_adults, max_children, size?, view?, sort, is_published
- `rooms`: room_type_id, number (unique), housekeeping_status, is_active
- `amenities`, `amenity_room_type`
- `rate_plans`: name, includes, meal_supplement_cents?, is_refundable, free_cancel_days?
- `room_prices`: room_type_id, rate_plan_id?, kind (weekday|weekend|season), starts_on?, ends_on?, amount_cents?, min_nights
- `stop_sells`: room_type_id, date (unique together)
- `extras`: name, unit (once|per_person|per_night), price_cents?, is_active

**Reservations**
- `reservations`: reference (unique), guest_id, status (pending|confirmed|checked_in|checked_out|cancelled|no_show), source, check_in, check_out, adults, children, child_ages (json), arrival_time, requests, total_cents, hold_expires_at?, offer_id?, created_by?
- `reservation_rooms`: reservation_id, room_type_id, room_id, rate_plan_id, nightly_prices (json)
- `reservation_extras`: reservation_id, extra_id, qty, unit_price_cents
- `room_blocks`: room_id, starts_on, ends_on, reason
- **`room_nights`**: room_id, date, reservation_id?, room_block_id?, **unique(room_id, date)**

**Restaurant**
- `dining_tables`: code, seats, area, status
- `table_bookings`: reference, guest_id, date, time, party_size, dining_table_id?, status
- `table_slots`: dining_table_id, date, slot, table_booking_id, **unique(dining_table_id, date, slot)**
- `menu_categories`, `menu_items`: category_id, name, description, price_cents?, is_available, photo
- `orders`: dining_table_id?, reservation_id?, status, bill_id
- `order_items`: order_id, menu_item_id, qty, unit_price_cents

**Day-outs**
- `dayout_packages`: slug, name, adult_price_cents?, child_price_cents?, starts_at?, ends_at?, daily_capacity, inclusions (json), is_published
- `dayout_days`: date (unique), capacity, booked, `CHECK (booked <= capacity)`
- `dayout_day_packages`: dayout_day_id, package_id, capacity, booked (unique together)
- `dayout_bookings`: reference, guest_id, package_id, date, adults, children, status, total_cents, arrived_at?, offer_id?

**Wedding hall**
- `wedding_packages`: name, price_per_plate_cents?, min_guests?, menu, decor, is_published
- `enquiries`: type (wedding|contact|group), guest_id, function_type, preferred_date, second_date, guests, wedding_package_id?, stage (new|contacted|site_visit|quoted|confirmed|lost), follow_up_at, notes
- `quotations`: enquiry_id, package_id, guests, plate_price_cents, hall_charge_cents, addons_cents, discount_cents, total_cents, sent_at
- `hall_events`: reference, enquiry_id?, guest_id, date, session, status (tentative|confirmed|completed|cancelled), package_id, guests, total_cents, hold_expires_at?
- `hall_date_locks`: date, session, hall_event_id, **unique(date, session)**
- `event_instalments`: hall_event_id, label, due_on, amount_cents, paid_at?
- `event_tasks`: hall_event_id, time, task, owner

**Billing**
- `bills`: number, guest_id, billable_type, billable_id, status (open|part_paid|paid|refund_due|void), tax_rate, totals
- `bill_items`: bill_id, description, service, qty, unit_price_cents, amount_cents
- `payments`: bill_id, type (payment|deposit|refund), method, amount_cents, gateway, gateway_reference (unique?), status, received_by?. No card data.
- `day_closes`: date (unique), cash_counted_cents, card_matched, closed_by
- `offers`: code (unique), title, service, discount_type, value?, starts_on?, ends_on?, usage_limit?, used_count, status

**Operations and website**
- `cleaning_tasks`: room_id, assigned_to, completed_at
- `repair_tickets`: room_id, problem, priority, status
- `messages`: channel, guest_id?, enquiry_id?, direction, body, read_at
- `message_templates`: key, channel, subject, body
- `page_contents`: page, key, value, draft_value (unique page + key)
- `media`: path, type, category, alt, slot, sort
- `faqs`: question, answer?, sort
- `settings`: key, value
- `contact_clicks`: kind (call|whatsapp), page, service, created_at

## Preventing double booking

| Thing | Lock (inside a transaction) | Database backstop |
| --- | --- | --- |
| Room | `FOR UPDATE` on the room type, then pick a free room | unique(room_id, date) |
| Hall | insert the date lock | unique(date, session) |
| Day-out | `FOR UPDATE` on the day row, then check both caps | `CHECK (booked <= capacity)` |
| Table | insert the slot | unique(table, date, slot) |
| Offer limit | `FOR UPDATE` on the offer | check inside the lock |

Cancel, no-show and expired holds release the rows. Tests include two real processes racing for the last room, hall date and day-out place.

## Folder structure

```
app/
  Actions/{Reservations,DayOuts,Hall,Restaurant,Billing}
  Enums/
  Http/{Controllers/{Site,Account,Admin},Middleware}
  Models/
  Payments/{PaymentGateway.php,FakeGateway.php}
  Policies/
  Services/{Availability,Pricing}
database/{migrations,factories,seeders}
resources/
  css/app.css            design tokens (Tailwind @theme)
  js/Pages/              one React page per screen
  js/Components/{ui,site,portal}
  js/Layouts/            Site, Booking, Portal
  js/lib/
  views/app.blade.php    the single HTML shell
routes/{web.php,account.php,admin.php}
tests/{Feature,Unit,Concurrency}
docs/  design/
```

The Laravel app goes in the project root next to `docs/` and `design/`.

## Phases

Each ends with tests, browser check steps, a commit, then a wait.

1. Setup (git init), tokens, fonts, layouts (site, booking, portal), components, states from the System screen.
2. Public pages W01 to W11, mobile home, click tracking, forms, 404.
3. Room booking B01 to B05, guest account, calendar, reservations, check-in/out, staff login and roles, minimum rooms/rates admin and bills needed for these.
4. Restaurant, day-outs, wedding hall, B06 to B08.
5. Full billing and day close, reports, housekeeping, messages, content, offers, users and settings. Channel sync screen is left as "later phase".

## Decisions and open questions

The defaults apply until the owner says otherwise.

1. **Database:** XAMPP ships MariaDB 10.4, which is past end of life. Will the live server run MySQL 8? *Default: build locally on MariaDB, keep SQL compatible with MySQL 8.*
2. **Day-out capacity:** Packages show a cap per package (10, 40, 60) but the bookings screen shows one daily total (/60). *Default: enforce both, counted in guests.*
3. **Hall:** one function per date, or separate day and night sessions? Should a tentative hold block the date? *Default: one per date; tentative blocks for 7 days (editable).*
4. **Room pricing:** how do weekday/weekend/season prices combine with Room only, B&B and Full board? *Default: room price by date plus a meal supplement per person. Weekend = Friday and Saturday.*
5. **Unpaid online bookings** (bank transfer, pay at resort): how long are rooms held? *Default: pending, staff confirm; bank transfer expires after 24 hours.*
6. **Currency and tax:** screens show LKR only, the content plan asks for LKR and USD. Are prices before tax? *Default: LKR only, tax added on top, rate set in Settings.*
7. **Confirmations:** the screen promises email and WhatsApp. WhatsApp needs a paid Business API provider. *Default: send email; staff send WhatsApp through a prefilled link; screen wording says so until a provider exists.*
8. **Google sign-in:** can you provide Google OAuth keys? *Default: build it, hide the button until keys are set.*
9. **Undesigned screens:** sign up, password reset, 404, maintenance, cookie notice. *Default: build them in the same style.*
10. **Real content:** do you have photos, rates, room list and policies now? Are the `.webp` files in Downloads resort photos? *Default: keep placeholders, upload through the portal later.*
11. **Hosting:** where will it run? *Default: ordinary PHP hosting with cron, no Redis.*
