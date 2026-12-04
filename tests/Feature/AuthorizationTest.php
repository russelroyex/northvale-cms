<?php

use App\Livewire\Admin;
use Illuminate\Support\Facades\Route;
use Livewire\Livewire;

beforeEach(function () {
    $this->admin = installCms();
});

it('protects every admin route', function () {
    $prefix = '/' . trim(cms_admin_path(), '/');
    foreach (Route::getRoutes() as $route) {
        $uri = '/' . ltrim($route->uri(), '/');
        if (!str_starts_with($uri, $prefix) || str_contains($uri, '{') || in_array($route->getName(), ['admin.login', 'admin.login.attempt'], true)) {
            continue;
        }
        $method = in_array('GET', $route->methods(), true) ? 'get' : 'post';
        $r = $this->{$method}($uri);
        expect($r->status())->toBeIn([302, 401, 403, 419], "$method $uri");
    }
});

it('refuses admin components to guests, inactive users and (for settings, users, email templates) editors', function () {
    foreach ([Admin\Dashboard::class, Admin\Leads::class, Admin\Media::class, Admin\Themes::class] as $c) {
        Livewire::test($c)->assertForbidden();
    }
    $editor = editor();
    $this->actingAs($editor);
    Livewire::test(Admin\Leads::class)->assertOk();
    foreach ([Admin\Settings::class, Admin\Users::class, Admin\EmailTemplates::class] as $c) {
        Livewire::test($c)->assertForbidden();
    }
    $editor->update(['is_active' => false]);
    Livewire::test(Admin\Leads::class)->assertForbidden();
});

it('creates an administrator from the command line', function () {
    $this->artisan('cms:create-admin', ['--email' => 'owner@example.com', '--password' => 'short'])->assertFailed();
    $this->artisan('cms:create-admin', ['--email' => 'owner@example.com', '--password' => 'A-long-enough-pass-2026'])->assertSuccessful();
    $this->post('/admin/login', ['email' => 'owner@example.com', 'password' => 'A-long-enough-pass-2026'])->assertRedirect('/admin');
});
