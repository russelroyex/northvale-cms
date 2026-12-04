<?php

use App\Http\Controllers\Site\FormController;
use App\Http\Controllers\Site\SeoController;
use App\Http\Controllers\Site\SiteController;
use App\Http\Controllers\Site\TrackController;
use Illuminate\Support\Facades\Route;

require __DIR__ . '/admin.php';

Route::get('/sitemap.xml', [SeoController::class, 'sitemap'])->name('sitemap');
Route::get('/robots.txt', [SeoController::class, 'robots'])->name('robots');

Route::post('/forms/contact', [FormController::class, 'contact'])->middleware('throttle:forms')->name('forms.contact');
Route::post('/forms/newsletter', [FormController::class, 'newsletter'])->middleware('throttle:forms')->name('forms.newsletter');
Route::post('/_t', [TrackController::class, 'collect'])->middleware('throttle:analytics')->name('analytics.collect');

// Public pages in English ("/…") and Arabic ("/ar/…"). The Arabic group must come before the catch-all page route.
$public = function (string $prefix = '') {
    Route::get('/blog/{slug}', [SiteController::class, 'post'])->where('slug', '[A-Za-z0-9-]+')->name($prefix . 'post');
    Route::get('/services/{slug}', [SiteController::class, 'service'])->where('slug', '[A-Za-z0-9-]+')->name($prefix . 'service');
    Route::get('/{slug}', [SiteController::class, 'page'])->where('slug', '[A-Za-z0-9-]+(?:/[A-Za-z0-9-]+)*')->name($prefix . 'page');
};
// Demo overview page (only with CMS_DEMO_MODE=true)
Route::get('/landing', [\App\Http\Controllers\Site\DemoController::class, 'landing'])->middleware('cms.demo-theme')->name('demo.landing');

Route::prefix('ar')->name('ar.')->middleware(['cms.locale:ar', 'cms.demo-theme'])->group(function () use ($public) {
    Route::get('/', [SiteController::class, 'home'])->name('home');
    $public();
});
Route::middleware(['cms.locale:en', 'cms.demo-theme'])->group(function () use ($public) {
    Route::get('/', [SiteController::class, 'home'])->name('home');
    $public();
});
