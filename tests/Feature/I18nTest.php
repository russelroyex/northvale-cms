<?php

use App\Cms\SectionStore;
use App\Models\Faq;
use App\Models\Lead;
use App\Models\Page;
use App\Models\Post;
use App\Support\Settings;

beforeEach(function () {
    installCms();
    app(Settings::class)->set(['i18n.arabic_enabled' => true]);
});

it('serves every page in Arabic, right-to-left', function () {
    $post = Post::published()->latest('published_at')->first();
    foreach (['/ar', '/ar/about-us', '/ar/services', '/ar/blog', '/ar/blog/' . $post->slug, '/ar/contact', '/ar/privacy-policy'] as $url) {
        $this->get($url)->assertOk()->assertSee('<html lang="ar" dir="rtl">', false);
    }
});

it('shows the Arabic translations installed with the CMS', function () {
    // the dictionary is imported by cms:install
    $this->get('/ar/contact')->assertSee('تواصل معنا');
    $this->get('/ar')->assertSee('الأسئلة الشائعة');
});

it('keeps internal links in the current language', function () {
    $html = $this->get('/ar/about-us')->getContent();
    expect($html)->toContain('href="/ar/contact')->not->toContain('href="/contact"')
        ->and($html)->toContain('hreflang="en" href="' . url('/about-us') . '"');
});

it('falls back to English when a text has no translation', function () {
    $faq = Faq::active()->ordered()->first();
    $faq->setTranslations('ar', ['question' => null])->save();
    $faq->update(['question' => 'Only in English?']);
    $this->get('/ar')->assertSee('Only in English?');
});

it('uses module translations on the Arabic site only', function () {
    $faq = Faq::active()->ordered()->first();
    $faq->setTranslations('ar', ['question' => 'سؤال تجريبي؟'])->save();
    $this->get('/ar')->assertSee('سؤال تجريبي؟');
    $this->get('/')->assertDontSee('سؤال تجريبي؟');
});

it('shows Arabic section text next to the English one', function () {
    $store = app(SectionStore::class);
    $scope = 'page:' . Page::where('template', 'home')->value('id');
    $sections = $store->working($scope, 'corporate-classic');
    $sections[] = $store->newSection('corporate-classic', 'cta-section');
    $last = array_key_last($sections);
    $sections[$last]['content']['t2'] = 'English heading here';
    $sections[$last]['content']['t2_ar'] = 'عنوان عربي هنا';
    $store->saveDraft($scope, 'corporate-classic', $sections);
    $store->publish($scope, 'corporate-classic');
    $this->get('/')->assertSee('English heading here')->assertDontSee('عنوان عربي هنا');
    $this->get('/ar')->assertSee('عنوان عربي هنا');
});

it('sends visitors to English when Arabic is switched off', function () {
    app(Settings::class)->set(['i18n.arabic_enabled' => false]);
    $this->get('/ar/about-us')->assertRedirect('/about-us');
    expect($this->get('/about-us')->getContent())->not->toContain('hreflang=');
});

it('answers Arabic forms in Arabic and records the language', function () {
    $this->postJson('/forms/contact', ['name' => 'سارة', 'email' => 'sara@example.com', '_lang' => 'ar', '_ts' => now()->subSeconds(10)->getTimestampMs()])
        ->assertOk()->assertJsonPath('message', setting('contact.success_message_ar'));
    expect(Lead::first()->data['language'])->toBe('Arabic');
    $this->postJson('/forms/contact', ['name' => 'x', 'email' => 'bad', '_lang' => 'ar', '_ts' => now()->subSeconds(10)->getTimestampMs()])
        ->assertStatus(422)->assertJsonPath('errors.email.0', 'يرجى إدخال بريد إلكتروني صالح.');
});

it('lists Arabic addresses in the sitemap', function () {
    $this->get('/sitemap.xml')->assertSee(url('/ar/about-us'), false);
});

it('hides the dark mode button when it is switched off', function () {
    app(Settings::class)->set(['site.dark_mode' => false]);
    $this->get('/')->assertSee('header button[aria-label="Toggle dark mode"]', false);
    app(Settings::class)->set(['site.dark_mode' => true]);
    $this->get('/')->assertDontSee('header button[aria-label="Toggle dark mode"],', false);
});
