<?php

use App\Livewire\Admin\Leads;
use App\Livewire\Admin\Media;
use App\Livewire\Admin\Settings;
use App\Livewire\Admin\Users;
use App\Models\Lead;
use App\Models\Service;
use App\Models\User;
use App\Support\DemoSnapshot;
use Illuminate\Support\Facades\File;
use Livewire\Livewire;

beforeEach(function () {
    $this->admin = installCms(true);
    config(['cms.demo.enabled' => true]);
    $this->artisan('cms:demo')->assertSuccessful();
    $this->demo = User::where('role', 'demo')->firstOrFail();
});

afterEach(function () {
    File::deleteDirectory(storage_path('app/demo'));
});

it('shows the demo account on the login page and signs in with it', function () {
    $email = config('cms.demo.email');
    $this->get('/admin/login')->assertOk()->assertSee($email)->assertSee('Sign in to the demo');
    $this->post('/admin/login', ['email' => $email, 'password' => config('cms.demo.password')])->assertRedirect('/admin');
    $this->actingAs($this->demo)->get('/admin')->assertOk()->assertSee('restored every 60 minutes');
});

it('lets the demo account open every screen, including settings and users', function () {
    foreach (['/admin/settings', '/admin/settings/users', '/admin/settings/email-templates', '/admin/design/themes', '/admin/leads', '/admin/settings/account'] as $url) {
        $this->actingAs($this->demo)->get($url)->assertOk();
    }
});

it('blocks security actions, deletions of leads, exports and uploads for the demo account', function () {
    $lead = Lead::create(['name' => 'Jane Doe', 'email' => 'jane.doe@gmail.com', 'phone' => '+971 50 123 4567', 'message' => 'Hi', 'status' => 'new']);
    $this->actingAs($this->demo);

    Livewire::test(Settings::class)->set('s.site__name', 'Hacked')->set('tab', 'general')->call('save')->assertDispatched('toast');
    expect(setting('site.name'))->not->toBe('Hacked');

    Livewire::test(Leads::class)->call('delete', $lead->id);
    expect(Lead::find($lead->id))->not->toBeNull();

    Livewire::test(Users::class)->call('toggleActive', $this->admin->id);
    expect($this->admin->fresh()->is_active)->toBeTrue();

    Livewire::test(Media::class)->call('_startUpload', 'uploads', [['name' => 'a.png', 'size' => 10, 'type' => 'image/png']], true)
        ->assertDispatched('upload:errored');

    $this->get('/admin/leads/export')->assertRedirect();
    $this->get('/admin/subscribers/export')->assertRedirect();
});

it('masks contact details for the demo account only', function () {
    Lead::create(['name' => 'Jane Doe', 'email' => 'jane.doe@gmail.com', 'phone' => '+971 50 123 4567', 'message' => 'Hi', 'status' => 'new']);
    $this->actingAs($this->demo)->get('/admin/leads')->assertDontSee('jane.doe@gmail.com')->assertSee('j•••@g••••.com', false);
    $this->actingAs($this->demo)->get('/admin/settings/users')->assertDontSee('admin@example.com');
    $this->actingAs($this->admin)->get('/admin/leads')->assertSee('jane.doe@gmail.com');
});

it('restores the saved content with cms:demo-reset', function () {
    $title = Service::first()->title;
    Service::query()->update(['title' => 'Changed']);
    $this->artisan('cms:demo-reset')->assertSuccessful();
    expect(Service::first()->title)->toBe($title)
        ->and(User::where('role', 'demo')->count())->toBe(1);
});

it('signs the demo account out when demo mode is switched off', function () {
    config(['cms.demo.enabled' => false]);
    $this->actingAs($this->demo)->get('/admin')->assertRedirect('/admin/login');
});

it('shows the static landing folder at /landing when it exists, with or without demo mode', function () {
    config(['cms.demo.enabled' => false]);
    $this->get('/landing')->assertOk()->assertSee('<base href="/landing/">', false)->assertSee('css/landing.css', false)
        ->assertHeader('Content-Security-Policy', "frame-ancestors 'self'");
});

it('shows the overview page and lets visitors switch designs', function () {
    $this->get('/landing')->assertOk()->assertSee('Six designs, one admin panel')->assertSee('Swiss Studio');
    $this->get('/?theme=swiss-studio')->assertOk()->assertSee('/themes/swiss-studio/', false)->assertSee('Demo · Swiss Studio', false);
    $this->get('/about-us')->assertOk()->assertSee('/themes/swiss-studio/', false);
    $this->get('/?theme=default')->assertOk()->assertSee('/themes/corporate-classic/', false);
});

it('allows framing only from the configured sites', function () {
    $this->get('/')->assertHeader('X-Frame-Options', 'SAMEORIGIN')
        ->assertHeader('Content-Security-Policy', "frame-ancestors 'self'");
    config(['security.allow_framing_from' => 'https://portfolio.example.com https://www.portfolio.example.com javascript:bad']);
    $r = $this->get('/');
    $r->assertHeader('Content-Security-Policy', "frame-ancestors 'self' https://portfolio.example.com https://www.portfolio.example.com");
    expect($r->headers->has('X-Frame-Options'))->toBeFalse();
});

it('removes script links typed into sections', function () {
    expect(\App\Cms\UrlGuard::html('<a href="javascript:alert(1)">x</a><a href=" java&#x09;script:x">y</a><img src="data:image/png;base64,AA"><a href="/about">z</a>'))
        ->toBe('<a href="#">x</a><a href="#">y</a><img src="data:image/png;base64,AA"><a href="/about">z</a>');
});
