# Theme pipeline — static HTML → editable CMS theme

This is how the six NorthVale themes were built, and how to add a new one (or start another project such as a
marketing, corporate or real-estate site) on the same admin panel.

```
HTML folder ──convert.py──► resources/themes/<slug>/   (Blade sections, field schemas, seed content, theme.json)
                           public/themes/<slug>/      (css, js, fonts, favicon)
theme.json "bindings" ───► lists read from content modules (blog, team, services, FAQ …)
previews.py ─────────────► theme card + section-library thumbnails
cms:install / cms:theme-refresh ─► content in the database, editable in the admin
pixel-diff/diff.py ──────► proof the rendered site matches the HTML
```

## 0. Tools

```bash
pip install beautifulsoup4 playwright pillow --break-system-packages   # Chromium for Playwright must be available
npm i --prefix /tmp/fonts @fontsource-variable/manrope @fontsource-variable/montserrat …   # the theme's fonts
```

Fonts are self-hosted. `convert.py` maps each Google font family used by the HTML to an `@fontsource` package in
`FONT_PKG` (top of the file); add a line there for any new family.

## 1. What the source HTML should look like

- One file per page, sharing a prefix: `home-02.html`, `home-02-about-us.html`, `home-02-services.html`,
  `home-02-service-details.html`, `home-02-blog.html`, `home-02-blog-details.html`, `home-02-portfolio.html`,
  `home-02-team.html`, `home-02-contact.html`. Shared legal pages (`privacy-policy.html` …) may sit beside them.
- Images under `assets/images/`, CSS/JS under `assets/`. No external build step; CDN fonts are fine.
- Page content is a sequence of top-level `<section>` blocks between a `<header>` and a `<footer>`. Section
  class names become section types (`services-section`, `faq-section`, …).
- Repeated cards should be real repeats (same element, same classes). Hand-numbered classes (`card-1`, `card-2`)
  still work but produce flat fields instead of add/remove lists.
- Forms: plain `<form>` markup. The site's `cms/nv-forms.js` posts any form with an email field to the leads
  module; the HTML's own fake-submit JavaScript should be removed (done automatically for the NorthVale files).

## 2. Convert

```bash
python3 tools/theme-converter/convert.py --src /path/to/html --prefix home-02 --slug editorial-agency \
    --name "Editorial Agency" --description "Bold editorial layout…" --out . --fonts /tmp/fonts/node_modules \
    --legal privacy-policy,terms-of-service,cookie-policy
python3 tools/theme-converter/make_article_template.py resources/themes/editorial-agency   # blog/legal article design
```

The converter writes, per section type: `sections/<type>.blade.php`, `schema/<type>.json` (admin form) and the
original content in `seed/content.json`. Every text, link, image, alt text, placeholder and embed becomes a field
(`t1`, `a1` …); repeated siblings become groups (`g1` …); per-item design differences are hidden values (`v1` …).
Header and footer go to `chrome/`. Re-running it keeps the hand-written parts of `theme.json`
(`bindings`, `compose`, `prose`, `labels`, `description`, `name`).

`make_article_template.py` creates `custom/article-section.blade.php`, which renders the real blog post (or a legal
page's text) in the theme's article design, and writes the `prose` map (classes for paragraphs, headings,
quotes, lists). Templates in `custom/` override the generated ones.

Inspect what was produced:

```bash
python3 tools/theme-converter/inspect_theme.py resources/themes/editorial-agency   # every field with sample values
```

## 3. Connect lists to content modules (`bindings`)

Without bindings every section is still fully editable, but lists such as team members or blog cards would be
typed per theme. Bindings make them read the shared modules. Start with the suggestions, then review:

```bash
python3 tools/theme-converter/suggest_bindings.py resources/themes/editorial-agency          # print
python3 tools/theme-converter/suggest_bindings.py resources/themes/editorial-agency --write  # merge
```

Reference (`theme.json` → `"bindings"` → section type → key):

```jsonc
"faq-section": {
  "g1": { "source": "faqs", "map": { "t1": "{index|pad:2}", "t2": "question", "t3": "answer" } }
},
"journal-section": {
  "$root":  { "source": "posts", "exclude_featured": true, "map": { "a2": "url", "t7": "title" } },     // a single record into top-level fields
  "g1":     { "source": "posts", "exclude_featured": true, "offset": 1, "limit": 3, "map": { … } }      // the rest as a list
},
"page-header-section": {
  "$root":      { "source": "context.service", "map": { "t2": "/ SERVICES / {title|upper}", "t4": "title_line1", "t5": "title_line2" } },
  "$root:post": { "source": "context.post",    "map": { "t4": "title_line1", "t6": "meta_line", "a2": "image" } },
  "$root:page": { "source": "context.page", "templates": ["legal"], "map": { "t4": "title_line1" } }
},
"services-section-2": {
  "g1": { "source": "services", "map": { "a1": "url", "t1": "title", "g1": { "each": "features", "map": { "t1": "$" } } } }
},
"people-section": {      // a hand-written (non-repeating) card list: one $root per card, "card" = the card's link field
  "$root":   { "source": "team_all", "card": "a1", "map": { "a2": "photo", "t4": "role|upper", "t5": "name" } },
  "$root:2": { "source": "team_all", "card": "a4", "offset": 1, "map": { … } }
}
```

- **Sources:** `posts`, `posts_featured`, `related_posts`, `services`, `other_services`, `case_studies`, `team`
  (leadership), `team_all`, `testimonials`, `clients`, `offices`, `stats`, `process`, `faqs`; the record being
  viewed: `context.post`, `context.service`, `context.page`; and its lists: `context.service.features`,
  `context.service.paragraphs`.
- **Options:** `limit`, `offset`, `repeat` (marquees), `exclude_featured`, `paginate` (blog list, 6 per page with
  `?category=`), `templates` (only on those page templates), `card` (remove the card when no record is left).
- **Map values:** a field (`title`), filters (`title|upper`, `date|date:M j, Y`, `index|pad:2`, `summary|limit:70`,
  `role|sentence`, `lower`, `words:20`, `default:…`, `first`, `strip`, `initial`), templates with placeholders
  (`"{read_minutes} min read · {date|date:M Y}"`), literals (`"=Read more"`), nested lists (`{ "each": …, "map": … }`).
- Field names per module are in each model's `cmsFields()` (`app/Models`). Useful composites: posts —
  `title_line1/2`, `meta_line`, `byline`, `chips`; case studies — `result`, `labels`, `chips`; testimonials —
  `role_company` ("CEO · Company"), `role_at` ("CEO, Company").
- Unmapped item keys (hidden design values) are taken from the original items, cycling if there are more records.
- Editors can unlink any bound list in the section editor to type it by hand.

`tools/theme-converter/bindings_03_06.py` is the complete worked example for four themes.

## 4. Pages the HTML does not have (`compose`)

```json
"compose": {
  "team":   ["page-header-section", "leadership-section-2", "cta-section"],
  "custom": ["page-header-section", "cta-section-2"],
  "legal":  ["page-header-section", "article-section", "cta-section-2"]
}
```

Used when a page template has no HTML of its own (new pages created in the admin, legal pages, Team / service
detail on a theme without them).

## 5. Previews, install, refresh

```bash
python3 tools/theme-converter/previews.py --src /path/to/html --theme-dir resources/themes/<slug> --public public/themes/<slug>
php artisan cms:install --theme=<slug>                 # new site, or add the theme to an existing one
php artisan cms:theme-refresh <slug> --force           # after re-converting: reload that theme's section content
```

Installing a theme never changes another theme's content or any module. Images are imported into the media
library; `/services/__first_service__` and `/blog/__first_post__` links are resolved to real records.

### Only CSS / JS changed in the HTML?

```bash
python3 tools/theme-converter/sync_assets.py --src /path/to/html            # all themes; add --dry-run to preview
```

Copies the updated stylesheets and `main.js` into `public/themes/*` without touching content. Browsers pick up
the new files automatically (asset URLs carry the file time). If the HTML markup changed, re-run `convert.py`
for that theme and then `cms:theme-refresh` (this reloads that theme's section text from the HTML).

### Arabic for a new theme

Themes need right-to-left CSS for `html[dir="rtl"]` (the NorthVale HTML ships it in each `custom.css`) and an Arabic
font. After installing a theme, run `php artisan cms:translations --export=missing.json`, translate the listed texts
into `database/translations/ar.json` (English text → Arabic; split headings use the key `"Heading␟highlighted part"`
with a two-item array) and run `php artisan cms:translations`.

## 6. Check pixel accuracy

```bash
php artisan serve --port=8010    # with PHP_CLI_SERVER_WORKERS=6
python3 tools/pixel-diff/diff.py --src /path/to/html --base http://127.0.0.1:8010 --theme <slug> \
    --pairs "home-02.html=/,home-02-about-us.html=/about-us,home-02-blog.html=/blog" --widths 1440,1024,768,390 --out /tmp/diff
```

Both sides use the same fonts, a frozen clock and finished reveal animations. Results for NorthVale: 0.00 % at
1024/768/390 for theme 01, under 0.1 % at 1440 (the nav label), all themes under 1 % before content binding.
After binding, differences are the module content itself (real articles, team, numbers instead of the HTML's
placeholders).

## 7. New project on the same admin

1. Copy this repository; rename the brand (`config/cms.php` → brand colours, defaults; logo files; `APP_NAME`).
   The admin's colour tokens are in `resources/css/admin.css` (`@theme`) — set them from the new logo and run
   `npm run build`.
2. Delete the old themes from `resources/themes` and `public/themes`, convert the new HTML (steps 1–6) and set
   `cms.default_theme`.
3. If the new site needs a module that does not exist (e.g. property listings), add a model + migration, describe
   its fields in `app/Cms/ModuleRegistry.php`, add it to `Bindings::SOURCES` / `records()`, and give it a
   `cmsFields()` method; the generic Content-blocks screen handles the admin form.
4. `php artisan test`, then the pixel diff.
