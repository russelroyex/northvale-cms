<?php

use App\Models\Post;
use App\Models\Service;

beforeEach(fn () => installCms());

it('renders every public page of the default theme', function () {
    $service = Service::active()->ordered()->first();
    $post = Post::published()->latest('published_at')->first();
    foreach (['/', '/about-us', '/team', '/services', '/services/' . $service->slug, '/portfolio', '/blog', '/blog/' . $post->slug,
                 '/contact', '/privacy-policy', '/terms-of-service', '/sitemap.xml', '/robots.txt'] as $url) {
        $this->get($url)->assertOk();
    }
});

it('shows module content in bound sections', function () {
    $service = Service::active()->ordered()->first();
    $service->update(['title' => 'Quantum Strategy']);
    $this->get('/services')->assertOk()->assertSee('Quantum Strategy');
    $this->get('/services/' . $service->slug)->assertSee('Quantum Strategy');
});

it('hides draft and scheduled articles from visitors', function () {
    $post = Post::published()->first();
    $post->update(['status' => 'draft']);
    $this->get('/blog/' . $post->slug)->assertNotFound();
    $post->update(['status' => 'published', 'published_at' => now()->addWeek()]);
    $this->get('/blog/' . $post->slug)->assertNotFound();
});

it('returns 404 for unknown pages', function () {
    $this->get('/no-such-page')->assertNotFound();
});

it('lists published pages and articles in the sitemap', function () {
    $post = Post::published()->first();
    $this->get('/sitemap.xml')->assertOk()->assertSee('/blog/' . $post->slug, false)->assertSee('/about-us', false);
});

it('sends security headers', function () {
    $this->get('/')->assertHeader('X-Content-Type-Options', 'nosniff');
});
