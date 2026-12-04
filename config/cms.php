<?php

return [
    // Admin panel path (change via Settings → Global → Security, or CMS_ADMIN_PATH in .env)
    'admin_path' => env('CMS_ADMIN_PATH', 'admin'),

    // Theme installed and activated on first setup
    'default_theme' => env('CMS_DEFAULT_THEME', 'corporate-classic'),

    'brand' => [
        'name' => 'NorthVale Partners',
        'short' => 'Northvale',
        // Colours extracted from the NorthVale Partners logo (used by the admin panel)
        'navy' => '#1B3150',
        'ink' => '#0B1320',
        'gold' => '#D4A24C',
        'gold_light' => '#F2CF7A',
        'gold_dark' => '#C8902F',
        'paper' => '#F2F0EA',
    ],

    /*
     | Public demo (e.g. a live preview for prospective customers).
     |  - CMS_DEMO_MODE=true adds a demo admin account (shown on the login page), the /landing overview page and a
     |    theme switcher for visitors. Security settings, users, exports, deletions of leads and uploads are blocked
     |    for the demo account, personal data in leads is masked, and content is restored every reset_minutes
     |    (cms:demo-reset, run by the scheduler).
     |  - Set up with:  php artisan cms:demo   (creates the demo account and saves the content to restore)
     */
    'demo' => [
        'enabled' => (bool) env('CMS_DEMO_MODE', false),
        'email' => env('CMS_DEMO_EMAIL', 'demo@northvale.co'),
        'password' => env('CMS_DEMO_PASSWORD', ''),
        'reset_minutes' => (int) env('CMS_DEMO_RESET_MINUTES', 60),
    ],

    // Password policy: minimum length for passwords people choose, and length of generated passwords
    // (new users, password resets, cms:install / cms:create-admin).
    'passwords' => [
        'min_length' => (int) env('CMS_PASSWORD_MIN_LENGTH', 12),
        'generated_length' => 20,
    ],


    // Default values for settings (Settings → Global). Stored values in the `settings` table override these.
    'defaults' => [
        'site.name' => 'NorthVale Partners',
        'site.tagline' => 'Business & Digital Marketing Agency',
        'site.url' => env('APP_URL', 'http://localhost'),
        'site.logo_header' => null,
        'site.logo_footer' => null,
        'site.favicon' => null,
        'site.timezone' => 'UTC',
        'seo.title_suffix' => ' | Northvale – Business & Digital Marketing Agency',
        'seo.default_description' => 'Northvale is a digital marketing and business agency offering SEO, paid media, social media, content and analytics services that help brands grow.',
        'seo.default_og_image' => null,
        'seo.robots_index' => true,
        'seo.organization_name' => 'Northvale',
        'scripts.head' => '',
        'scripts.body' => '',
        'contact.notify_emails' => '',
        'contact.success_message' => 'Thank you — we will be in touch',
        'contact.autoresponder' => true,
        'contact.rate_limit' => 5,
        'newsletter.success_message' => 'Thank you — you are subscribed',
        'recaptcha.enabled' => false,
        'recaptcha.site_key' => '',
        'recaptcha.secret_key' => '',
        'recaptcha.min_score' => 0.5,
        'mail.enabled' => false,
        'mail.host' => '',
        'mail.port' => 587,
        'mail.username' => '',
        'mail.password' => '',
        'mail.encryption' => 'tls',
        'mail.from_address' => '',
        'mail.from_name' => 'NorthVale Partners',
        'analytics.enabled' => true,
        'analytics.ga4_id' => '',
        'analytics.geoip_path' => '',
        'analytics.exclude_admins' => true,
        'analytics.retention_days' => 395,
        'security.admin_path' => null,
        // language & display
        'i18n.arabic_enabled' => false,
        'site.dark_mode' => true,
        'seo.title_suffix_ar' => ' | نورث فيل – وكالة أعمال وتسويق رقمي',
        'seo.default_description_ar' => 'نورث فيل وكالة أعمال وتسويق رقمي تقدم خدمات تحسين محركات البحث والإعلانات المدفوعة ووسائل التواصل الاجتماعي والمحتوى والتحليلات لمساعدة العلامات التجارية على النمو.',
        'contact.success_message_ar' => 'شكرًا لك — سنتواصل معك قريبًا',
        'newsletter.success_message_ar' => 'شكرًا لك — تم اشتراكك بنجاح',
    ],

    // Settings whose values are stored encrypted
    'encrypted' => ['mail.password', 'recaptcha.secret_key'],
];
