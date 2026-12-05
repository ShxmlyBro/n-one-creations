# CLAUDE.md: N One Creations website

Project brief for Claude Code. Read this before making changes.

## The business
- **N One Creations**: on-site wall printing, all island, based in Galle, Sri Lanka.
- Owner: Shamly. Brand colours: blue `#013B64`, orange `#F58634`. Logo: paint-stroke "N" mark + "N ONE CREATIONS" text.
- Contact: WhatsApp/phone +94 74 090 5189, nonewallprint@gmail.com, instagram.com/n_one_creations.
- Pricing: Rs. 750 per sq ft for printing (may change later). Transport is charged extra, depending on location (amount not defined yet). All estimates say "printing estimate" + transport extra.
- Booking rules: one team, **one job per day**, a print takes 3 to 5 hours, available any day 08:00 to 22:00. **Any date from today can be booked.** Dates less than 5 days away are flagged short notice (`short_notice` column): customer is told to call/WhatsApp first, owner email subject starts "SHORT NOTICE". Manual approval of bookings. Online cancel/reschedule until 2 days before (confirmed by Shamly).
- New business: **no portfolio, no testimonials, no invented facts**. If information is missing, use a clearly labelled placeholder and ask.
- Reference site for inspiration only (not to copy): https://www.visualado.lk/

## Stack (decided, keep consistent)
- PHP 8.2+, **no framework**. Front controller `public/index.php`, tiny router `app/Router.php`, routes in `app/routes.php`.
- Templates: plain PHP in `templates/` (`layout.php`, `partials/`, `pages/`). Always escape output with `e()`.
- MySQL/MariaDB via PDO with prepared statements (from the booking stage). Migrations as SQL files in `database/migrations/`.
- Hand-written CSS in `public/assets/css/main.css` (design tokens at the top). No Bootstrap/Tailwind.
- Vanilla JS in `public/assets/js/` as progressive enhancement. Features must still work without JS where practical.
- Self-hosted fonts: Montserrat 700 (headings), Inter 400/600 (body).
- Only dependency: PHPMailer v6.10.0, vendored in `lib/PHPMailer/` (no Composer, so shared hosting needs no install step).
- Hosting target: Sri Lankan cPanel shared hosting (Apache/LiteSpeed). Must not require Node, Docker or a long-running process. Do not depend on cron for correctness (e.g. expire pending bookings lazily on request).
- Timezone: Asia/Colombo everywhere (PHP and DB session).
- Strict CSP is set in `app/bootstrap.php`: no inline scripts or styles, no third-party hosts. Update the CSP deliberately if something external is added.

## Content and config
- Business details, pricing and booking rules: `config/site.php` (moves to DB-backed settings when the admin panel is built).
- Pricing maths lives in `app/Quote.php`; `public/assets/js/site.js` mirrors it. Keep both in sync; the server is the source of truth.
- Secrets in `.env` (never commit). See `.env.example`.

## Run locally
```bash
cp .env.example .env            # then set DB_USER / DB_PASS
php bin/generate-key.php
php bin/migrate.php
php bin/create-admin.php "Name" email@example.com
php -S localhost:8000 -t public dev-router.php
```

## Progress
- [x] Stage 1: structure, design system, homepage, instant quote (/quote, works with and without JS), SEO basics (meta, OG, LocalBusiness JSON-LD, sitemap, robots), mobile quick-action bar. Lighthouse 99-100 in all four categories.
- [x] Stage 2: booking system.
  - Customer: `/book` (calendar + hourly start 08:00 to 17:00, details, review). Works without JS (plain date input).
  - Pending holds the date until the owner decides (no auto-expiry). One job per day.
  - Customer private link `/booking/{ref}/{sig}`: view, reschedule (back to pending), cancel until `cancel_cutoff_days` before.
  - Owner: signed links from email `/owner/booking/{ref}/{sig}` (confirm, decline, cancel, complete) and `/owner/upcoming/{sig}`. Stage 4 admin login will replace these.
  - Double booking: `Booking::ensureDayRow()` outside the transaction, then `SELECT ... FOR UPDATE` on `booking_days` + locking count. Deadlocks retried in `Database::transaction()`. Tested with 25 parallel requests: exactly 1 succeeds.
  - Spam: CSRF (session), honeypot `website`, signed time trap `ts` (min 3 s), per-IP rate limit (`rate_limits` table).
  - Emails: `Notify` + `templates/emails/`. With empty `MAIL_PASS`, mail is written to `storage/mail/`.
  - CLI: `bin/generate-key.php`, `bin/migrate.php`, `bin/block-date.php`.
- [x] Stage 3: `/contact` page + form (`app/Enquiry.php`, `app/contact-routes.php`, `enquiries` table, migration 003). Owner alert email with WhatsApp/email reply buttons; receipt to sender if email given. Requires phone or email matching the chosen reply method. Same spam guards as booking; 5/hour limit. Nav "Contact" now goes to `/contact`.
- [x] Stage 4: admin panel `/admin` (`app/admin-routes.php`, `templates/admin/`, `public/assets/css/admin.css`).
  - Auth (`app/Auth.php`): multiple admins (`admins` table), Argon2id, session regenerate, 2 h idle timeout, lockout 5 tries/15 min per email (10 per IP), forced change of temporary passwords, sessions end on password change/deactivation. First admin: `php bin/create-admin.php "Name" email`.
  - Bookings: list/search/tabs, detail with transport cost (`transport_lkr`), private `admin_notes`, confirm/decline/cancel/complete/reopen, move (any day with no other booking, even blocked), re-send confirmation, WhatsApp message builder, add booking manually (`source = admin`).
  - Transport is shown to customers only when status is confirmed/completed (manage page + confirmation email, with total).
  - Calendar month view + block/unblock ranges. Messages (enquiries) status + notes.
  - Settings (`app/Settings.php`, `settings` table) override `config/site.php` via `site()`: pricing, booking rules, contact details (phone auto-derives display/E.164/WhatsApp), homepage text (`content.*`, `*word*` = orange highlight).
  - Old `/owner/...` email links redirect to `/admin`.
- [x] Dark mode: tokens in `main.css` (`:root` light, `[data-theme=dark]` + `prefers-color-scheme`), toggle `theme_toggle()` + `public/assets/js/theme.js`, cookie `theme`, `/theme` route for no-JS. Colours must use tokens (`--card`, `--heading`, `--ink`, `--muted`, `--line`, `--tint`, `--primary`, status `--ok-*`/`--warn-*`/`--err-*`), never raw hex.
- [x] Stage 5: launch readiness.
  - `/privacy` notice (PDPA No. 9 of 2022; key provisions in force 1 Jan 2027). Retention periods in `config/site.php` > `privacy` (2 years bookings, 12 months messages: defaults, confirm with Shamly).
  - Admin permanent delete: finished bookings (not pending/confirmed) and messages.
  - Production: friendly 500 page via `set_exception_handler` (details only in log), `favicon.ico`.
  - Deployment = single folder inside htdocs/public_html. Root `.htaccess` rewrites to `public/` and 404s private paths; every private folder has `Require all denied`. Tested on Apache 2.4 + PHP 8.3: all private files blocked, Lighthouse 100/100/100/100.
  - No SSH on InfinityFree: `/install` web installer (enabled only while `INSTALL_TOKEN` >= 20 chars is in .env; token unlock with 5-try limit; runs `Migrator`, creates first admin only if none exist). `bin/migrate.php` uses the same `Migrator`.
  - `bin/package.sh` builds `dist/n-one-creations-upload.zip`. Full steps in `DEPLOY.md` (FileZilla to ftpupload.net, SSL automatic on free subdomains, then enable HTTPS redirect in root .htaccess).

- [x] Feature: wall preview on `/quote` (`templates/partials/wall-preview.php`, `public/assets/js/wall-preview.js`, samples in `public/assets/img/samples/*.webp` with `-thumb.webp` thumbnails, room photo `public/assets/img/wall/room.webp`, config `wall_preview` incl. `photo` scale points).
  - Room photo in an SVG, scaled so ceiling-to-floor = 12 ft (50 units = 1 ft); phones zoom in on the wall via data-view-narrow. 16 x 12 ft wall, 1 ft non-printable border (hatched), 14 x 10 ft printable area (dashed), dimension labels + legend. Server-rendered, works without JS.
  - Design is an SVG `<image>` with preserveAspectRatio meet ("Whole design") or slice ("Fill print area"), inside a clipPath of the printable rect, so it can never reach the border.
  - Uploads: PNG/JPG only, max 15 MB, read via object URL (never sent to server; CSP img-src includes blob:). Low-resolution warning under 15 ppi at printed size. Drag and drop supported.
  - "Use this size in my quote" copies the printed size into wall 1 of the existing calculator.
  - Tested: tests/wall_preview_test.py (53 checks incl. pixel check that the border looks the same as the empty wall for every design).
- [x] Feature: Sinhala language (app/Lang.php, translations/si.php).
  - English source text is the key: `t('English', ['var' => x])` in PHP, `window.nocT('English', {var: x})` in JS (texts used by JS go in the 'js' section, printed as a JSON data block on Sinhala pages only).
  - `lang` cookie set by /lang?set=si|en&back=... (works without JS). Same URLs for both languages; `Vary: Cookie` header. Admin, installer and all emails are always English (`Lang::force('en')` in Notify).
  - Editable homepage texts: `site_text()` reads `si.*` settings (defaults in config/site.php 'si', editable in Admin > Settings > Website text in Sinhala).
  - Dates "2026 දෙසැම්බර් 4, සිකුරාදා", times "පෙ.ව. 8:00", districts shown in Sinhala but stored in English.
  - Fonts: Noto Sans Sinhala (OFL) with unicode-range, preloaded only on Sinhala pages; a 2 KB subset draws the "සිංහල" button on English pages.
  - Sinhala menu folds into the menu button up to 1200px wide (longer words); English folds at 1020px.
  - The folder is called translations/ (not lang/) because a lang/ folder would block the /lang address on Apache.
  - Tested: tests/si_test.py (58 checks), tests/i18n_keys.py (every t()/nocT() text has a translation, placeholders match). Review sheet for Shamly and his team: Claude Sheet "N One Creations Sinhala translation review".

## Decisions from Shamly
- Customers choose date + hourly start time. Always 1 day per job (no multi-day blocking). Emails go to owner + customer (if email given).
- No minimum lead time; short-notice warning instead (5 days). Build order: stage 3, then stage 4.
- Hosting: preview on InfinityFree free subdomain first. Gmail SMTP tested and working on Shamly's Mac.
- Transport is calculated manually per booking, discussed privately, entered in admin, shown to client with the confirmation. 2 or 3 admins. Dark mode wanted.

## Open questions for Shamly
1. Confirm data retention periods on /privacy (2 years / 12 months are defaults).
1b. Sinhala translations are drafts until Shamly and a team member review them (review Sheet).
2. .lk domain + paid Sri Lankan hosting still pending (DEPLOY.md has the move steps).

## Working rules
- Work in small stages; test each stage before moving on. Never claim something was tested unless it was.
- Every button, link and form must actually work.
- Check the current file before overwriting it. Keep code readable so Shamly can make small edits himself.
- Writing style for copy and docs: no em dashes.
- Verify in a browser at 1366px and 390px widths; keep Lighthouse 90+ in all categories.
