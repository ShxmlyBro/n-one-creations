# N One Creations website

Wall printing business website: homepage, instant quote calculator, booking calendar with manual approval, and (in later stages) contact form and admin panel.

**Stack:** PHP 8.2+ (no framework), MySQL/MariaDB, hand-written CSS, vanilla JavaScript. Runs on ordinary cPanel shared hosting. The only third-party code is PHPMailer, kept in `lib/PHPMailer/`, so there is nothing to install with Composer.

## Current status: Stage 5 complete (ready to deploy)

**To put the site online, follow [DEPLOY.md](DEPLOY.md).**

| Done | Next stages |
|---|---|
| Homepage, instant quote, SEO basics (stage 1) | Optional next: photo gallery once you have completed jobs |
| Booking calendar: any date from today, date + start time, one job per day | |
| Admin panel at `/admin` for 2 or 3 admins (stage 4) | |
| Dark mode (follows the device, with a toggle in the header) | |
| Privacy notice at `/privacy`, permanent delete for finished bookings and messages (stage 5) | |
| Deployment kit: protected single-folder upload, web installer at `/install`, `bin/package.sh` (stage 5) | |
| Wall preview on `/quote`: room photo with a to-scale 16 x 12 ft wall, 1 ft unprintable border, 6 sample designs (incl. the logo), upload your own (stays in the browser) | |
| Sinhala: a සිංහල / English button in the header translates every customer page (same addresses, English by default). Admin panel and emails stay English | |
| Short-notice warning for dates under 5 days away (still bookable) | |
| Contact page with message form, owner alert + customer receipt emails (stage 3) | |
| Customer private link: view, reschedule, cancel | |
| Owner emails with private Confirm / Decline links, upcoming bookings list | |
| Double-booking protection (tested with 25 simultaneous requests) | |
| Spam protection: CSRF, honeypot, time trap, rate limit | |

## Run it on your Mac

1. Install Homebrew (skip if `brew -v` already works):
   ```bash
   /bin/bash -c "$(curl -fsSL https://raw.githubusercontent.com/Homebrew/install/HEAD/install.sh)"
   ```
2. Install PHP:
   ```bash
   brew install php
   php -v        # should show 8.2 or newer
   ```
3. Install and start MySQL (first time only):
   ```bash
   brew install mysql
   brew services start mysql
   ```
4. Create the database and a user for the site (first time only, choose your own password):
   ```bash
   mysql -u root -e "CREATE DATABASE none_creations CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
   CREATE USER 'noc'@'localhost' IDENTIFIED BY 'choose-a-password';
   GRANT ALL ON none_creations.* TO 'noc'@'localhost'; FLUSH PRIVILEGES;"
   ```
5. Set up the project (in the project folder):
   ```bash
   cp .env.example .env          # skip if you already have .env
   ```
   Open `.env` and set `DB_USER=noc` and `DB_PASS=` to the password you chose. If your `.env` was made before stage 2, add a line `APP_KEY=` at the end.
   ```bash
   php bin/generate-key.php      # creates APP_KEY in .env
   php bin/migrate.php           # creates the database tables
   ```
6. Start the local server:
   ```bash
   php -S localhost:8000 -t public dev-router.php
   ```
7. Create your admin login (first time only). You will be asked to type a password:
   ```bash
   php bin/create-admin.php "Shamly" nonewallprint@gmail.com
   ```
8. Open http://localhost:8000 for the website and http://localhost:8000/admin for the admin panel. Press `Ctrl + C` in Terminal to stop the server.

## Admin panel (`/admin`)

| Page | What you can do |
|---|---|
| Dashboard | Bookings waiting for a decision, the next 14 days, new messages |
| Bookings | Search and filter; open a booking to set the **transport cost**, add private notes, confirm, decline, cancel, complete, move it to another date, or send the details on WhatsApp. **Add a booking** for phone or WhatsApp customers |
| Calendar | Month view of all bookings; block and unblock days (holidays, leave) |
| Messages | Contact form messages; mark as replied or closed, add notes |
| Settings | Price per sq ft, transport wording, working days and hours, short-notice days, cancel cutoff, contact details, homepage text |
| Admins | Add more admins, deactivate them, reset passwords |

**Transport cost:** agree it privately with the customer, enter it on the booking, then **Save and confirm**. The customer sees the transport amount and estimated total only after the booking is confirmed (on their booking page and in the confirmation email). If you change it later, use **Re-send confirmation**.

**Security:** passwords are hashed (Argon2id where available), sessions expire after 2 hours of inactivity, logins are locked for 15 minutes after 5 wrong attempts, new admins must change their temporary password, and changing a password or deactivating an admin ends their sessions.

## How bookings work

1. The customer picks an available date (any day from today) and start time (8 am to 5 pm), enters their details and sends the request. Dates less than 5 days away are marked **short notice**: the customer is asked to WhatsApp or call you first, but can still book. Your email subject starts with "SHORT NOTICE".
2. The date is **held** for them straight away (status: *Awaiting confirmation*), so nobody else can take it.
3. You get an email with **Open in admin panel** and **WhatsApp the customer** buttons. Any admin can then log in to confirm or decline.
4. When you confirm or decline, the customer is emailed (if they gave an email address). WhatsApp them either way.
5. Customers get a private link to view, move or cancel their booking up to 2 days before the date. A moved booking goes back to *Awaiting confirmation*.

**Emails in local development:** while `MAIL_PASS` is empty in `.env`, emails are not sent. They are saved in `storage/mail/` so you can open them in a browser.

**Sending real emails (Gmail):** turn on 2-Step Verification for nonewallprint@gmail.com, create an App Password at https://myaccount.google.com/apppasswords, and put it in `.env` as `MAIL_PASS=` (no spaces).

**Blocking days off:** use Admin > Calendar. The command line also works:
```bash
php bin/block-date.php 2026-12-25 "Christmas"
php bin/block-date.php 2027-01-10 2027-01-14 "Leave"
php bin/block-date.php --list
php bin/block-date.php --remove 2026-12-25
```

**Booking rules** (short-notice days, hours, cancellation cutoff, rate limit) are in `config/site.php` > `booking`.

**Prices:** Rs. 750 per sq ft for printing (`config/site.php` > `pricing`). Transport is charged separately, and every estimate says so. The admin panel (stage 4) will let you change prices without editing code.

## Contact form

`/contact` stores each message in the `enquiries` table and emails you, with Reply on WhatsApp / Reply by email buttons. If the sender gives an email address, they get a copy. Senders must give a phone number or email that matches how they want you to reply. Spam protection is the same as bookings, with a limit of 5 messages per hour per visitor.

## Folder structure

```
n-one-creations/
├── app/              PHP code (bootstrap, router, routes, quote logic, helpers)
├── config/site.php   Business details, pricing, booking rules  <- edit this for content changes
├── templates/        Page layout, pages and reusable partials
├── public/           The only folder visitors can reach (web root)
│   ├── index.php     Front controller
│   ├── .htaccess     Rewrites, caching, security rules for Apache/LiteSpeed
│   └── assets/       css, js, fonts, img
├── storage/logs/     PHP error log (not public)
├── storage/mail/     Emails saved during local development
├── database/         SQL migrations (run with php bin/migrate.php)
├── bin/              Command-line tools: generate-key, migrate, create-admin, block-date, package.sh
├── templates/admin/  Admin panel pages
├── lib/PHPMailer/    Email library (v6.10.0)
├── .htaccess         Live server: hides everything except public/
├── live-env.example  Template for the live server's .env
├── DEPLOY.md         Step-by-step guide to putting the site online
├── dev-router.php    Local development server router only
└── .env              Secrets and environment settings (never commit or upload publicly)
```

## Common edits

- **Phone, email, Instagram, description:** `config/site.php` > `contact` / `description`
- **Price per square foot:** `config/site.php` > `pricing.rate_per_sqft` (the calculator, pricing table and WhatsApp message all update from this one value)
- **Short-notice days, working hours, cancellation cutoff:** `config/site.php` > `booking`
- **Transport wording / estimate note:** `config/site.php` > `pricing`
- **Email templates:** `templates/emails/`
- **Sinhala wording:** `translations/si.php`. Each line is `'English text' => 'Sinhala text'`. Keep anything in `{curly brackets}` exactly as it is (the site fills in numbers, names and links there). A text that is missing simply shows in English. The homepage texts you edit in Admin > Settings have their own Sinhala boxes under "Website text in Sinhala": if you change the English there, update the Sinhala too.
- **Wall preview size, border, room photo and sample designs:** `config/site.php` > `wall_preview`. Samples live in `public/assets/img/samples/` as `name.webp` plus a small `name-thumb.webp`; the room photo is `public/assets/img/wall/room.webp`. If you swap the room photo, update the `photo` pixel positions (ceiling line, floor line, wall centre) so the scale stays correct.

## Deploying (summary, full guide in DEPLOY.md)

- `bash bin/package.sh` builds `dist/n-one-creations-upload.zip` (no `.env`, logs or notes inside).
- Unzip it, add a live `.env` (from `live-env.example`), and upload **everything** into `htdocs` (InfinityFree) or `public_html` (cPanel).
- The root `.htaccess` sends visitors to `public/` and hides all other files. Each private folder also has its own "deny" `.htaccess`.
- Open `/install` with the `INSTALL_TOKEN` to create the database tables and the first admin, then remove `INSTALL_TOKEN` from `.env`.
