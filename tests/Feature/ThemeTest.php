<?php

use App\Cms\SectionStore;
use App\Cms\ThemeInstaller;
use App\Cms\ThemeRegistry;
use App\Models\Faq;
use App\Models\Page;

beforeEach(fn () => installCms(allThemes: true));

it('installs all six themes', function () {
    expect(array_keys(app(ThemeRegistry::class)->available()))->toHaveCount(6);
});

it('renders the home page of every theme', function () {
    foreach (array_keys(app(ThemeRegistry::class)->available()) as $slug) {
        app(ThemeInstaller::class)->activate($slug);
        $this->get('/')->assertOk();
        $this->get('/about-us')->assertOk();
    }
});

it('keeps each theme\'s content when switching themes', function () {
    $store = app(SectionStore::class);
    $home = Page::where('template', 'home')->first();
    $scope = 'page:' . $home->id;

    $sections = $store->working($scope, 'corporate-classic');
    $sections[] = $store->newSection('corporate-classic', 'cta-section');
    $last = array_key_last($sections);
    $key = collect($sections[$last]['content'])->keys()->first(fn ($k) => preg_match('/^t\d+$/', $k));
    $sections[$last]['content'][$key] = 'Unique corporate headline';
    $store->saveDraft($scope, 'corporate-classic', $sections);
    $store->publish($scope, 'corporate-classic');
    $this->get('/')->assertSee('Unique corporate headline');

    app(ThemeInstaller::class)->activate('editorial-agency');
    $this->get('/')->assertOk()->assertDontSee('Unique corporate headline');

    app(ThemeInstaller::class)->activate('corporate-classic');
    $this->get('/')->assertSee('Unique corporate headline');
});

it('shares module content across themes', function () {
    Faq::active()->ordered()->first()->update(['question' => 'Is this shared everywhere?']);
    foreach (['corporate-classic', 'editorial-agency', 'soft-modern'] as $slug) {
        app(ThemeInstaller::class)->activate($slug);
        $this->get('/')->assertSee('Is this shared everywhere?');
    }
});

it('does not show unpublished drafts to visitors', function () {
    $store = app(SectionStore::class);
    $scope = 'page:' . Page::where('template', 'home')->value('id');
    $sections = $store->working($scope, 'corporate-classic');
    $sections[] = $store->newSection('corporate-classic', 'cta-section');
    $last = array_key_last($sections);
    $key = collect($sections[$last]['content'])->keys()->first(fn ($k) => preg_match('/^t\d+$/', $k));
    $sections[$last]['content'][$key] = 'Draft only text';
    $store->saveDraft($scope, 'corporate-classic', $sections);

    $this->get('/')->assertDontSee('Draft only text');
});
