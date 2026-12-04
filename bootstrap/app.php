<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->validateCsrfTokens(except: ['_t']);
        $middleware->alias([
            'cms.admin' => \App\Http\Middleware\EnsureAdmin::class,
            'cms.locale' => \App\Http\Middleware\SetLocale::class,
            'cms.no-demo' => \App\Http\Middleware\BlockInDemo::class,
            'cms.demo-theme' => \App\Http\Middleware\DemoTheme::class,
        ]);
        $middleware->redirectGuestsTo(fn () => route('admin.login'));
        $middleware->web(append: [\App\Http\Middleware\SecurityHeaders::class]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
