# Public demo mode

Turn any installation into a public try-out site for prospective clients.

| Address | What it is |
|---|---|
| `/landing` | Overview page: the static page in `public/landing/` (edit freely), or, if that folder is deleted, a built-in overview of all designs and the demo login. |
| `/?theme=<slug>` | Shows another installed design to that visitor only. A small **Demo** button (bottom left) switches designs too. |
| `/admin/login` | Shows the demo account and a **Sign in to the demo** button. |

## Switch it on

In `.env`:

```
CMS_DEMO_MODE=true
CMS_DEMO_EMAIL=demo@example.com
CMS_DEMO_PASSWORD=          # generate one: openssl rand -base64 12   (shown publicly on the login page — never reuse it)
CMS_DEMO_RESET_MINUTES=60
```

`cms:demo` refuses to run while `CMS_DEMO_PASSWORD` is empty.

Then:

```bash
php artisan config:clear
php artisan cms:demo          # creates the demo account and saves the content the demo is restored to
php artisan config:cache
```

The scheduler restores the content every `CMS_DEMO_RESET_MINUTES` (cron: `* * * * * cd /path/to/app && php artisan schedule:run`).
Run `php artisan cms:demo` again after you change the demo content yourself; `php artisan cms:demo-reset` resets now.

## What the demo account can and cannot do

- It opens every screen and can try every content tool (sections, blog, content blocks, themes, colours, menus, Arabic).
- It cannot save global settings, email templates, users or its own account, export leads/subscribers, delete
  leads, subscribers or media, or upload files.
- Emails and phone numbers of leads, subscribers and other users are masked; mail-server details are hidden.
- In demo mode the site never sends the visitor auto-reply or the newsletter welcome email.
- Leads, subscribers, analytics and user accounts are never reset.

## Showing the site in an iframe on another website

```
ALLOW_FRAMING_FROM="https://portfolio.example.com https://www.portfolio.example.com"
```

Pages then send `Content-Security-Policy: frame-ancestors 'self' https://portfolio.example.com …` and no
`X-Frame-Options`. HTTPS is required (`APP_URL=https://…`): session cookies are then sent as
`SameSite=None; Secure; Partitioned` so sign-in and forms work inside the frame. For the static landing page on
Apache, put the same origins into `public/landing/.htaccess`.

Check: `curl -sI https://your-demo-domain/landing/ | grep -iE "x-frame|content-security"`.
