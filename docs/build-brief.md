# Sisiliyana Stone Resort: build brief for Claude Code

Design source (52 screens): https://claude.ai/artifact/KLHuxX7C4zwqEkyHdrCpza
Content plan: https://claude.ai/artifact/KBLZ5jedoTv75CMJ5gTjwU

Where this brief and the screens differ from the content plan, follow the screens and ask the owner.

## Business facts (from the resort's Facebook page and logo)

| Item | Value |
| --- | --- |
| Name | Sisiliyana Stone Resort (සිසිලියානා) |
| Tagline | Where life happens |
| Hotline and WhatsApp | 071 884 2278 (`tel:+94718842278`, `https://wa.me/94718842278`) |
| Email | sisilianastoneresort@gmail.com (spelled this way on the page) |
| Location | Gonapola 12410, Sri Lanka |
| Hours | Always open |
| Social proof | 92% recommend (64 reviews), 7.8K followers, as of 30 Dec 2026 |

## Goal and CTA rules

- The primary action on every public page is calling the hotline. WhatsApp is second, online booking third.
- Show the number in the header, the hero, the closing band and a sticky bar (full width on mobile).
- Track clicks on `tel:` and `wa.me` links, with the page and service, so conversion can be measured.

## Tokens

| Token | Value | Use |
| --- | --- | --- |
| night | #0b0906 | Website ground, portal sidebar |
| surface | #15110a | Cards on dark |
| line | #3a2f15, #6d5719 | Borders on dark |
| gold | #d4af37 | Accent, active state |
| gold-light | #f2d479 | Headings and links on dark |
| gold-ink | #7a5c0e | Gold text on light |
| gold-gradient | 100deg, #b8891f, #f7e29a (repeating) | Primary buttons |
| ivory | #f6efdd | Light sections, forms |
| portal-ground | #f7f3e8 | Portal background |

Fonts: Cormorant Garamond (headings), Manrope (body and portal), Noto Serif Sinhala (Sinhala name).
Radius: pills 40px, cards 16 to 20px, portal controls 10px.

## Motion

| Effect | Spec |
| --- | --- |
| Entrance | Fade and rise 40px, 1s, cubic-bezier(.2,.8,.2,1), 150ms stagger |
| Hero image | Scale 1 to 1.12 over 14s, alternating |
| Primary button | Gradient shimmer, 6s loop |
| Hotline | Pulse ring, 1.8s |
| Service ticker | Continuous scroll, 28s |
| Scroll reveal | Sections rise on entering the view (IntersectionObserver fallback) |
| Cards | Lift 10px with gold shadow, .45s |

To add in the build (not shown in the mock-ups): page transitions with the View Transitions API (gold curtain or cross-fade, under 400ms), shared-element transition from room card to room detail, gallery lightbox, and gold skeleton loaders.
All motion must stop under `prefers-reduced-motion`. Animate only transform and opacity where possible.

## Routes

| Screen file | Route |
| --- | --- |
| Main, Rooms, RoomDetail | /, /rooms, /rooms/[slug] |
| Restaurant, DayOut, Wedding | /restaurant, /day-out, /wedding-hall |
| Offers, Gallery, About, Contact, FAQ | /offers, /gallery, /about, /contact, /faq |
| BookSearch, BookRates, BookExtras, BookPay, BookDone | /book, /book/rooms, /book/extras, /book/payment, /book/done |
| BookDayout, BookTable, BookWedding | /book/day-out, /book/table, /book/wedding |
| SignIn, ManageBooking, MyBookings | /account/sign-in, /account/manage, /account/bookings |
| PortalLogin, Dashboard, Calendar | /admin/login, /admin, /admin/calendar |
| Reservations, NewReservation, ReservationDetail | /admin/reservations, /new, /[id] |
| CheckIn, CheckOut, Guests | /admin/check-in, /admin/check-out, /admin/guests |
| Tables, Menus, Orders | /admin/restaurant/tables, /menus, /orders |
| Packages, DayoutBookings | /admin/day-outs/packages, /bookings |
| HallCalendar, Enquiries, WeddingPackages, EventBooking | /admin/hall, /enquiries, /packages, /events/[id] |
| RoomsAdmin, OffersAdmin, Channels, Users | /admin/settings/rooms, /offers, /channels, /users |
| Housekeeping, Billing, Reports, Messages, Content | /admin/housekeeping, /billing, /reports, /messages, /content |

MobileHome, MobileBooking and System are references, not routes.
The screens are saved as HTML in `design/` (Main is `design/home.html`).

## Build notes

- Stack: Laravel (latest stable), Blade, Livewire, Alpine.js, Tailwind CSS, MySQL, role-based auth.
- Core records: room type, room, rate, reservation, guest, table, menu item, order, day-out package, day-out booking, hall event, enquiry, bill, payment, offer, user.
- Prevent double booking of rooms, hall dates and day-out capacity in the database, not only in the screens.
- Use a hosted payment page or fields; never store card numbers.
- Booking.com and Agoda sync needs a channel manager provider. Treat it as a later phase.
- Portal screens are designed for desktop and tablet; the sidebar stacks on narrow screens.

Suggested order: design tokens and public pages, then room booking and calendar, then restaurant, day-outs and hall, then billing and reports.

## Confirm before launch

Everything in [brackets] is a placeholder. These are also **sample content I made up** and must be replaced with real details:

- Room types and features, amenities, menu dishes
- Day-out hours and inclusions, facilities list (including pool, garden and parking)
- Wedding package names and inclusions, offers and promo codes
- All guest, staff, booking and report data in the portal
- Photos (every tinted box is a photo slot) and the map
