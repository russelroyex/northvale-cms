<?php

use App\Cms\SectionStore;
use App\Livewire\Admin\Blog\Edit;
use App\Models\Lead;
use App\Models\Page;
use App\Models\Post;
use App\Models\User;
use Illuminate\Support\Facades\URL;
use Livewire\Livewire;

beforeEach(function () {
    $this->admin = installCms();
});

it('sends guests to the login page', function () {
    $this->get('/admin')->assertRedirect('/admin/login');
    $this->get('/admin/leads')->assertRedirect('/admin/login');
});

it('logs in an active administrator', function () {
    $this->post('/admin/login', ['email' => 'admin@example.com', 'password' => 'Secret!2026pass'])->assertRedirect('/admin');
    $this->assertAuthenticatedAs($this->admin);
});

it('refuses wrong passwords and inactive accounts', function () {
    $this->post('/admin/login', ['email' => 'admin@example.com', 'password' => 'wrong'])->assertSessionHasErrors();
    $this->admin->update(['is_active' => false]);
    $this->post('/admin/login', ['email' => 'admin@example.com', 'password' => 'Secret!2026pass'])->assertSessionHasErrors();
    $this->assertGuest();
});

it('opens every admin screen for an administrator', function () {
    $post = Post::first();
    $page = Page::first();
    foreach (['/admin', '/admin/leads', '/admin/blog', '/admin/blog/create', "/admin/blog/{$post->id}/edit", '/admin/pages',
                 "/admin/pages/{$page->id}", '/admin/design/homepage', '/admin/design/themes', '/admin/faq', '/admin/media',
                 '/admin/analytics', '/admin/content/services', '/admin/content/team', '/admin/settings', '/admin/settings/account',
                 '/admin/settings/email-templates', '/admin/settings/header-footer', '/admin/settings/users'] as $url) {
        $this->actingAs($this->admin)->get($url)->assertOk();
    }
});

it('keeps editors out of administrator settings', function () {
    $editor = editor();
    $this->actingAs($editor)->get('/admin/blog')->assertOk();
    $this->actingAs($editor)->get('/admin/settings')->assertForbidden();
    $this->actingAs($editor)->get('/admin/settings/users')->assertForbidden();
});

it('creates and publishes an article', function () {
    $this->actingAs($this->admin);
    Livewire::test(Edit::class)
        ->set('title', 'A brand new article')
        ->set('excerpt', 'Short summary.')
        ->set('body', '<p>Body text <script>bad()</script></p>')
        ->call('save', 'publish')
        ->assertHasNoErrors();
    $post = Post::where('slug', 'a-brand-new-article')->firstOrFail();
    expect($post->status)->toBe('published')->and($post->body)->not->toContain('<script');
    auth()->logout();
    $this->get('/blog/a-brand-new-article')->assertOk()->assertSee('A brand new article');
});

it('deletes leads one by one and in bulk', function () {
    $ids = collect(range(1, 3))->map(fn ($i) => Lead::create(['name' => "L$i", 'email' => "l$i@example.com", 'status' => 'new'])->id);
    $this->actingAs($this->admin);
    Livewire::test(\App\Livewire\Admin\Leads::class)->call('delete', $ids[0]);
    expect(Lead::count())->toBe(2);
    Livewire::test(\App\Livewire\Admin\Leads::class)->set('selected', [(string) $ids[1], (string) $ids[2]])->call('deleteSelected');
    expect(Lead::count())->toBe(0);
});

it('lists, adds, unsubscribes, deletes and exports newsletter subscribers', function () {
    $this->postJson('/forms/newsletter', ['email' => 'reader@example.com', '_ts' => now()->subSeconds(5)->getTimestampMs()])->assertOk();
    $this->actingAs($this->admin)->get('/admin/subscribers')->assertOk()->assertSee('reader@example.com');
    Livewire::test(\App\Livewire\Admin\Subscribers::class)->set('newEmail', 'Added@Example.com')->call('add')->assertHasNoErrors();
    expect(\App\Models\NewsletterSubscriber::where('email', 'added@example.com')->exists())->toBeTrue();
    $id = \App\Models\NewsletterSubscriber::where('email', 'reader@example.com')->value('id');
    Livewire::test(\App\Livewire\Admin\Subscribers::class)->call('toggleStatus', $id);
    expect(\App\Models\NewsletterSubscriber::find($id)->status)->toBe('unsubscribed');
    $csv = $this->get('/admin/subscribers/export?tab=all')->assertOk()->streamedContent();
    expect($csv)->toContain('reader@example.com')->toContain('added@example.com');
    Livewire::test(\App\Livewire\Admin\Subscribers::class)->set('selected', [(string) $id])->call('deleteSelected');
    expect(\App\Models\NewsletterSubscriber::count())->toBe(1);
});

it('links the logo to the homepage', function () {
    $html = $this->get('/about-us')->getContent();
    preg_match('#<header.*?</header>#s', $html, $h);
    expect($h[0])->toMatch('#<a [^>]*href="/"#')->and($html)->toContain('class="nv-home-link"');
});

it('highlights new leads on the dashboard', function () {
    Lead::create(['name' => 'Fresh Lead', 'email' => 'fresh@example.com', 'status' => 'new']);
    $this->actingAs($this->admin)->get('/admin')->assertOk()->assertSee('1 new lead waiting for a reply')->assertSee('Fresh Lead');
});

it('neutralises spreadsheet formulas in the CSV export', function () {
    Lead::create(['name' => '=HYPERLINK("http://x")', 'email' => 'a@example.com', 'status' => 'new']);
    $csv = $this->actingAs($this->admin)->get('/admin/leads/export')->assertOk()->streamedContent();
    expect($csv)->toContain("'=HYPERLINK");
});

it('requires a signature and a signed-in user for previews', function () {
    $this->get('/?_draft=1')->assertForbidden();
    $signed = URL::temporarySignedRoute('home', now()->addMinutes(5), ['_draft' => 1]);
    $this->get($signed)->assertForbidden();
    $this->actingAs($this->admin)->get($signed)->assertOk();
});

it('shows the draft in preview but not on the live site', function () {
    $store = app(SectionStore::class);
    $scope = 'page:' . Page::where('template', 'home')->value('id');
    $sections = $store->working($scope, 'corporate-classic');
    $sections[] = $store->newSection('corporate-classic', 'cta-section');
    $last = array_key_last($sections);
    $key = collect($sections[$last]['content'])->keys()->first(fn ($k) => preg_match('/^t\d+$/', $k));
    $sections[$last]['content'][$key] = 'Preview only text';
    $store->saveDraft($scope, 'corporate-classic', $sections);

    $signed = URL::temporarySignedRoute('home', now()->addMinutes(5), ['_draft' => 1]);
    $this->actingAs($this->admin)->get($signed)->assertSee('Preview only text');
    auth()->logout();
    $this->get('/')->assertDontSee('Preview only text');
});
