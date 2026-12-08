<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        channels: __DIR__.'/../routes/channels.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->statefulApi();
        $middleware->redirectUsersTo('/chats');
        $middleware->validateCsrfTokens(except: ['push/renew', 'receipts/push/*', 'call/*/decline/*', 'call/*/ringing/*', 'group-call/*/decline/*']);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        //
    })->create();
