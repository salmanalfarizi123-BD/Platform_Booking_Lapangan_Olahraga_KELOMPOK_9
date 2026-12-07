<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

$onVercel = getenv('VERCEL') || isset($_ENV['VERCEL']) || isset($_SERVER['VERCEL']);

if ($onVercel) {
    $tmpStorage = '/tmp/storage';
    foreach ([
        $tmpStorage,
        $tmpStorage.'/framework',
        $tmpStorage.'/framework/cache',
        $tmpStorage.'/framework/cache/data',
        $tmpStorage.'/framework/sessions',
        $tmpStorage.'/framework/views',
        $tmpStorage.'/logs' ,
        $tmpStorage.'/fonts',
    ] as $dir) {
        if (! is_dir($dir)) {
            mkdir($dir, 0777, true);
        }
    }
}

$app = Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->trustProxies(at: '*'); // <-- BARIS BARU
        // Webhook Midtrans dikecualikan dari proteksi request forgery langsung di definisi route-nya.
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();

if ($onVercel) {
    $app->useStoragePath('/tmp/storage');
}

return $app;