# NorthVale Partners — website & CMS

Laravel 12 · Livewire 4 · Blade · MySQL. The public site is rendered from six interchangeable themes converted
pixel-for-pixel from the supplied HTML (`home-01` … `home-06`). Everything on every page is editable in the admin
panel, and switching themes never touches pages, articles, leads, media, SEO or settings.

| Theme | Source | Slug |
|---|---|---|
| Corporate Classic (default) | home-01 | `corporate-classic` |
| Editorial Agency | home-02 | `editorial-agency` |
| Luxury Advisory | home-03 | `luxury-advisory` |
| Swiss Studio | home-04 | `swiss-studio` |
| Soft Modern | home-05 | `soft-modern` |
| Creative Collage | home-06 | `creative-collage` |

---

## 1. Requirements

- PHP 8.2+ with `pdo_mysql`, `mbstring`, `openssl`, `fileinfo`, `gd` (or `imagick`), `intl`, `zip`
- MySQL 8 / MariaDB 10.6+ (SQLite works for local development)
- Composer 2
- Node 20+ only if you change the admin panel's CSS/JS (the compiled build in `public/build` is included)

## 2. Install

```bash
composer install --no-dev --optimize-autoloader
cp .env.example .env            # set APP_URL and the DB_* values
php artisan key:generate
php artisan migrate --force
php artisan cms:install --all-themes --email=you@northvale.co
```

`cms:install` links storage, imports the original content of every theme (text, images → media library, blog
articles, team, services, FAQ…), creates the menus and email templates, activates Corporate Classic and creates
the first administrator. Without `--password` it prints a generated password — sign in and change it under
**Settings → Account**.

Admin panel: `https://your-domain/admin` (change the address under **Settings → Security** or `CMS_ADMIN_PATH`).

Useful options:

```bash
php artisan cms:install --theme=soft-modern          # activate another theme at install
php artisan cms:theme-refresh swiss-studio --force   # re-import a theme's original section content (after re-converting it)
php artisan cms:analytics-prune                      # delete analytics older than the retention period
php artisan cms:translations --enable                # fill in missing Arabic texts from database/translations/ar.json and switch Arabic on
php artisan cms:translations --export=missing.json   # list English texts that have no Arabic yet
php artisan cms:demo                                 # demo mode: create the demo account and save the content to reset to
php artisan cms:demo-reset                           # demo mode: restore that content now
php artisan test                                     # feature test suite (Pest)
```

## 3. Production checklist

- `.env`: `APP_ENV=production`, `APP_DEBUG=false`, correct `APP_URL` (https), `SESSION_SECURE_COOKIE=true`.
- Web root must point at `public/`. Run `php artisan storage:link` if `public/storage` is missing.
- Cache config and views on deploy: `php artisan config:cache && php artisan view:cache`.
  **Do not use `route:cache` unless you rebuild it after changing the admin address** in Settings → Security.
- Cron (analytics retention and scheduled tasks):
  `* * * * * cd /path/to/site && php artisan schedule:run >> /dev/null 2>&1`
- Queue: not required. Emails are sent after the response (`defer`). If you prefer a worker, set
  `QUEUE_CONNECTION=database` and run `php artisan queue:work`.
- Writable: `storage/` and `bootstrap/cache/`.
- Backups: database + `storage/app/public/media`.

## 4. Settings to fill in after install (admin → Settings)

| Where | What |
|---|---|
| General | Site name, URL, favicon, timezone |
| Language & display | Arabic website on/off (`/ar/…`, right-to-left) and the dark-mode button on/off |
| Email | SMTP host, port, user, password (stored encrypted), from address. Use **Send test**. |
| Forms | Who receives enquiries, autoresponder on/off, success messages, rate limit |
| reCAPTCHA | v3 site + secret key, minimum score (forms still have a honeypot and timing check without it) |
| Analytics | On/off, exclude admins, retention days, optional GA4 ID, optional GeoLite2 path for countries |
| Scripts | Head and end-of-body snippets (admins only; for tags such as GTM or chat widgets) |
| Security | Admin panel address |

Country data: download the free MaxMind **GeoLite2-City.mmdb** (or Country), upload it to the server (e.g.
`storage/app/geoip/GeoLite2-City.mmdb`) and enter that path in Settings → Analytics. Behind Cloudflare the
`CF-IPCountry` header is used automatically.

## 5. What the admin can do

- **Dashboard** – new leads, visits, top pages, recent activity.
- **Leads** – tabs by status, search, filters, detail drawer with notes, delete (one or several at once), CSV export
  (formula-safe). New leads are highlighted at the top of the dashboard.
- **Subscribers** – newsletter sign-ups from the site's subscribe forms: search, filter, add by hand, mark as
  unsubscribed, delete (one or several), CSV export.
- **Blog** – rich-text editor (headings become the table of contents, images, quotes, key-figure rows), categories,
  tags, featured article, scheduling, per-article SEO and share image.
- **Pages & SEO** – every page's sections (edit, reorder, hide, duplicate, add from the theme's section library),
  meta title/description, canonical, share image, indexing; legal pages have a text editor.
- **Content blocks** – services, case studies, team, testimonials, clients, offices, key numbers, process steps.
  Theme sections that show these lists read them from here, so one edit updates every theme. Any bound list can be
  "unlinked" in the section editor to type its content by hand instead.
- **FAQ**, **Media** (uploads re-encoded, SVG sanitised, usage shown), **Visitor analytics** (first-party,
  cookie-less; no invented numbers), **Header & Footer** (menus, logos, footer columns), **Email templates**,
  **Users** (admin / editor roles), **Account**.
- **Themes** – activate, preview any theme with your content before activating, per-theme colours and fonts.
- **Homepage builder** – the home page's sections for the active theme.

Every edit is saved as a draft; **Preview** shows it on the real site (signed, expiring link), **Publish** makes it
live, and **History** restores any of the last 30 published versions.

### Arabic (right-to-left)

- Switch it on under **Settings → Language & display**. The Arabic site lives at `/ar/…` (e.g. `/ar/about-us`), the
  header's EN / عربي button switches between the two, and search engines get `hreflang` links and both languages in
  the sitemap.
- All original content ships with an Arabic translation (`database/translations/ar.json`, imported by `cms:install`
  and `cms:translations`).
- Editing: page sections and the header/footer have an **English | العربية** switch in the editor; blog articles and
  pages have an **Arabic** tab; content blocks, FAQ, blog categories, menu labels and form thank-you texts have Arabic
  fields. An empty Arabic field shows the English text. Links and images are shared by both languages.
- Enquiries sent from Arabic pages are marked "Language: Arabic" in Leads.

### Public demo and iframes

- `CMS_DEMO_MODE=true` (then `php artisan cms:demo`) adds a demo admin account shown on the login page, the `/landing`
  overview of all designs, a design switcher for visitors (`?theme=<slug>`) and a content reset every
  `CMS_DEMO_RESET_MINUTES` (scheduler). The demo account cannot change settings, users or email templates, export,
  delete leads/subscribers/media or upload; contact details are masked for it.
- `ALLOW_FRAMING_FROM="https://portfolio.example.com"` lets those sites show this site in an iframe
  (`Content-Security-Policy: frame-ancestors 'self' …`, no `X-Frame-Options`). Needs https.
- `/landing` shows the static page in `public/landing/` (index.html, css/, js/, assets/) when that folder exists.
- Step-by-step public demo setup: [`docs/DEMO-MODE.md`](docs/DEMO-MODE.md).

## 6. Security notes

- Themes are code and are installed from `resources/themes` by a developer; the admin cannot upload theme code.
- Public forms: CSRF, honeypot, minimum fill time, rate limiting, optional reCAPTCHA v3, markup stripped.
- All rich text is sanitised with HTMLPurifier; uploaded images are re-encoded; SVGs are sanitised.
- Admin: login throttling, inactive accounts blocked, role checks on admin-only screens, security headers,
  encrypted SMTP / reCAPTCHA secrets, activity log.
- Analytics stores no cookies and no IP addresses (visitor hash rotates daily with a secret salt).
- Script links (`javascript:` and non-image `data:` URLs) typed into link or embed fields are removed when pages are rendered.
- Framing is limited to this site unless `ALLOW_FRAMING_FROM` lists other sites.

## 7. Adding or re-converting a theme

See [`docs/THEME-PIPELINE.md`](docs/THEME-PIPELINE.md). In short: convert the HTML with
`tools/theme-converter/convert.py`, connect lists to content modules with `bindings` in `theme.json`, generate
previews, then `php artisan cms:install --theme=<slug>` (or `cms:theme-refresh`) and check it with the
pixel-diff tool.

## 8. Notes on the source HTML

- Some numbers differ between pages of the original HTML (e.g. key figures on the home vs about page). The CMS
  shows one set from **Content blocks → Key numbers** everywhere.
- In home-06 the footer's service links differ per page in the source; the CMS uses one footer.
- The navigation label "Home 01 ▾" (a demo switcher in the HTML) is shown as "Home".
- Content modules (services, team, articles…) are shared by all themes; each theme keeps its own page layouts and
  section text.
