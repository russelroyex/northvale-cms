<?php

use App\Http\Controllers\Admin\AuthController;
use App\Http\Controllers\Admin\ExportController;
use App\Http\Controllers\Admin\PreviewController;
use App\Livewire\Admin;
use Illuminate\Support\Facades\Route;

/*
| Admin panel. The path is configurable (Settings → Global → Security, or CMS_ADMIN_PATH).
*/
Route::prefix(cms_admin_path())->name('admin.')->group(function () {
    Route::get('login', [AuthController::class, 'show'])->middleware('guest')->name('login');
    Route::post('login', [AuthController::class, 'login'])->middleware(['guest', 'throttle:login'])->name('login.attempt');
    Route::post('logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

    Route::middleware(['auth', 'cms.admin'])->group(function () {
        Route::get('/', Admin\Dashboard::class)->name('dashboard');

        Route::get('leads', Admin\Leads::class)->name('leads');
        Route::get('leads/export', [ExportController::class, 'leads'])->middleware('cms.no-demo')->name('leads.export');
        Route::get('subscribers', Admin\Subscribers::class)->name('subscribers');
        Route::get('subscribers/export', [ExportController::class, 'subscribers'])->middleware('cms.no-demo')->name('subscribers.export');

        Route::get('blog', Admin\Blog\Index::class)->name('blog');
        Route::get('blog/create', Admin\Blog\Edit::class)->name('blog.create');
        Route::get('blog/{post}/edit', Admin\Blog\Edit::class)->name('blog.edit');

        Route::get('pages', Admin\Pages\Index::class)->name('pages');
        Route::get('pages/{page}', Admin\Pages\Edit::class)->name('pages.edit');

        Route::get('content/{module}', Admin\Modules::class)->where('module', '[a-z-]+')->name('modules');
        Route::get('faq', Admin\Faqs::class)->name('faq');
        Route::get('media', Admin\Media::class)->name('media');
        Route::get('analytics', Admin\Analytics::class)->name('analytics');

        Route::get('design/themes', Admin\Themes::class)->name('themes');
        Route::get('design/homepage', Admin\Homepage::class)->name('homepage');
        Route::get('settings/header-footer', Admin\HeaderFooter::class)->name('header-footer');
        Route::get('settings/account', Admin\Account::class)->name('account');

        Route::get('preview', [PreviewController::class, 'show'])->name('preview');

        Route::middleware('cms.admin:admin')->group(function () {
            Route::get('settings', Admin\Settings::class)->name('settings');
            Route::get('settings/email-templates', Admin\EmailTemplates::class)->name('email-templates');
            Route::get('settings/users', Admin\Users::class)->name('users');
        });
    });
});
