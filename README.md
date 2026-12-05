# N One Creations

Website and booking system for **N One Creations**, a wall printing business in Galle that prints murals, logos and designs directly onto walls anywhere in Sri Lanka.

**Live site:** [nonecreations.gt.tc](https://nonecreations.gt.tc)

![Homepage](docs/screenshots/home.webp)

Customers can work out a price, see their design on a wall drawn to scale, and book a date. The team manages bookings and messages in a private admin panel. The whole site works in English and Sinhala, on phones and computers, in light and dark mode.

## Screenshots

| Wall preview (drawn to scale) | Booking calendar |
|---|---|
| ![Wall preview](docs/screenshots/wall-preview.webp) | ![Booking](docs/screenshots/booking.webp) |

| Sinhala, dark mode | Phone (English) | Phone (Sinhala) |
|---|---|---|
| ![Sinhala homepage in dark mode](docs/screenshots/home-sinhala-dark.webp) | ![Phone, English](docs/screenshots/mobile-en.webp) | ![Phone, Sinhala](docs/screenshots/mobile-si-quote.webp) |

## Features

**For customers**
- **Instant quote:** enter one or more wall sizes and get the printing cost straight away, then send it on WhatsApp with one tap. Works without JavaScript too.
- **Wall preview:** a room photo with a 16 × 12 ft wall marked to scale, the 1 ft unprinted border and the 14 × 10 ft print area. Try sample designs or upload your own (the image never leaves the device). Shows the exact printed size and price, and warns when an image is too small to print sharply.
- **Booking calendar:** live availability, one job per day, a date and a start time. Dates less than 5 days away are flagged as short notice but can still be booked.
- **Private booking link:** customers can view, reschedule or cancel their booking up to 2 days before.
- **Contact form** with email receipts.
- **English and Sinhala:** a සිංහල / English button translates every customer page, including the calendar, error messages, dates and times.
- **Dark mode** that follows the device, with a manual toggle.

**For the team (`/admin`)**
- Dashboard of upcoming jobs, new requests and messages.
- Confirm or decline bookings, add the transport cost (agreed privately with each customer), move or cancel jobs, and create bookings taken by phone.
- Calendar for blocking days off.
- Inbox for contact messages.
- Settings page for pricing, booking rules, contact details and homepage text in both languages, with no code changes.
- Accounts for 2 or 3 admins.

**Emails:** customers and the business get confirmation, change and cancellation emails through Gmail SMTP.

## How it's built

| Part | Choice | Why |
|---|---|---|
| Backend | PHP 8.2, no framework | Runs on cheap shared hosting, easy for the owner to edit |
| Database | MySQL / MariaDB (PDO) | Available on every host |
| Frontend | Plain HTML, CSS and JavaScript | Fast pages; JavaScript only adds to pages that already work without it |
| Email | PHPMailer over Gmail SMTP | Reliable delivery from free hosting |
| Fonts | Self-hosted Montserrat, Inter and Noto Sans Sinhala | No third-party requests. The Sinhala font only downloads on Sinhala pages |
| Hosting | InfinityFree (preview), moving to a .lk domain | Low cost |

**Double-booking protection:** each date has a row that is locked inside a database transaction (`SELECT ... FOR UPDATE`) before a booking is saved. This was tested by sending 25 booking requests for the same day at the same moment.

**Security**
- Strict Content Security Policy with no inline scripts.
- CSRF tokens, a honeypot field, a minimum fill time and per-IP rate limits on every form.
- Admin passwords hashed with Argon2id, plus login lockout, session timeout and forced change of temporary passwords.
- Customer booking links signed with HMAC.
- All secrets kept in `.env`, outside the web root.

**Performance and accessibility:** Lighthouse scores 99 to 100 in every category for the main pages, in both languages, measured on a production-style Apache setup.

**Translations:** English text is the key (`t('Book a date')`). Sinhala lives in [`translations/si.php`](translations/si.php), and anything missing falls back to English. Emails and the admin panel stay in English.

## Project structure

```
app/            routes, booking logic, availability, auth, email, translations helper
config/         business settings (prices, hours, contact details, wall preview)
database/       SQL migrations
public/         the web root: index.php, CSS, JavaScript, fonts, images
templates/      page, admin and email templates
translations/   Sinhala text
bin/            command-line tools (migrate, create admin, block a date, build the upload package)
```

## Running it locally

You need PHP 8.2+ and MySQL or MariaDB.

```bash
cp .env.example .env          # then fill in your database and email details
php bin/generate-key.php      # creates APP_KEY
php bin/migrate.php           # creates the tables
php bin/create-admin.php "Your Name" you@example.com   # first admin account
php -S 127.0.0.1:8000 -t public dev-router.php
```

[GUIDE.md](GUIDE.md) is the full owner's guide: setup, the admin panel, how bookings work and common edits. [DEPLOY.md](DEPLOY.md) covers putting the site online.

## Credits

Built by Shamly for N One Creations. Built with the help of Claude (Anthropic).

Copyright © 2026 N One Creations. All rights reserved. The code is shared here to show the work; please don't reuse the branding or images.
